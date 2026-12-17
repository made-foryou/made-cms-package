<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Data\LinkTargetDescription;
use Made\CmsPackage\Content\Data\LinkTargetFile;
use Made\CmsPackage\Content\Data\LinkTargetPage;
use Made\CmsPackage\Content\Data\LinkTargetStrip;
use Made\CmsPackage\Content\Data\ListedLink;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkScope;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Support\Locale;

/**
 * What an editor reads of the destination of a link, the same in the picker (LinkTargetResponse) and on the screen
 * Links: its name, what it is with its address, and what the last check of an address found.
 */
final readonly class LinkWords
{
    private const string TEXTS = 'made-cms-package::cms.edit.link_target.';

    /**
     * @param  list<LinkTargetStrip>  $strips  the strips of the page of a strip, to tell two of one type apart
     */
    private function __construct(
        private LinkKind $kind,
        private LinkStanding $standing,
        private ?string $url,
        private ?string $email,
        private ?string $subject,
        private ?string $phone,
        private ?LinkTargetPage $page,
        private ?LinkTargetStrip $strip,
        private array $strips,
        private ?LinkTargetFile $file,
        private ?int $responseMs,
        private ?CarbonImmutable $checkedAt,
    ) {}

    public static function ofTarget(LinkTargetDescription $description): self
    {
        $target = $description->target;

        return new self(
            $target->kind,
            $description->standing,
            $target->url,
            $target->email,
            $target->subject,
            $target->phone,
            $description->page,
            $description->strip,
            $description->strips,
            $description->file,
            $description->responseMs,
            $description->checkedAt,
        );
    }

    public static function of(ListedLink $link): self
    {
        return new self(
            $link->kind,
            $link->standing,
            $link->url,
            $link->email,
            $link->subject,
            $link->phone,
            $link->page,
            $link->strip,
            $link->strips,
            $link->file,
            $link->responseMs,
            $link->checkedAt,
        );
    }

    /**
     * The name of the destination: the title of a page, the strip on it, an address without its scheme, an email, a
     * phone number or a file.
     */
    public function title(): string
    {
        return match ($this->kind) {
            LinkKind::Page => $this->page === null ? self::text('gone') : Emphasis::plain($this->page->title),
            LinkKind::Strip => match (true) {
                $this->page === null => self::text('gone'),
                $this->strip === null => self::text('strip_gone'),
                default => self::text('title_strip', ['page' => Emphasis::plain($this->page->title), 'strip' => self::nameOfStrip($this->strip, $this->strips)]),
            },
            LinkKind::Address => (string) preg_replace('~^https?://(www\.)?~i', '', (string) $this->url),
            LinkKind::Email => (string) $this->email,
            LinkKind::Phone => (string) $this->phone,
            LinkKind::File => $this->file === null ? self::text('gone') : $this->file->name.'.'.$this->file->extension,
        };
    }

    /**
     * What kind of destination it is, with the address of a page or a strip and the details of a file.
     */
    public function sub(): string
    {
        return match ($this->kind) {
            LinkKind::Page => match (true) {
                $this->page === null => self::text('gone_sub'),
                $this->page->path === null || $this->standing === LinkStanding::InBin => self::text('sub.in_bin'),
                default => self::text('sub.'.($this->page->article ? 'article' : 'page').($this->standing === LinkStanding::Draft ? '_draft' : ''), ['path' => $this->page->path->value]),
            },
            LinkKind::Strip => match (true) {
                $this->page === null || $this->strip === null => self::text('gone_sub'),
                $this->page->path === null || $this->standing === LinkStanding::InBin => self::text('sub.in_bin'),
                default => self::text(match ($this->standing) {
                    LinkStanding::Draft => 'sub.strip_draft',
                    LinkStanding::Hidden => 'sub.strip_hidden',
                    default => $this->page->article ? 'sub.article_strip' : 'sub.strip',
                }, ['path' => $this->page->path->value.'#'.$this->strip->anchor]),
            },
            LinkKind::Address => self::text(LinkScope::of($this->kind, $this->url) === LinkScope::Elsewhere ? 'sub.elsewhere' : 'sub.site'),
            LinkKind::Email => $this->subject === null ? self::text('sub.email') : self::text('sub.email_subject', ['subject' => $this->subject]),
            LinkKind::Phone => self::text('sub.phone'),
            LinkKind::File => $this->file === null ? self::text('gone_sub') : implode(' · ', array_filter([
                self::text('sub.file'),
                $this->file->extension,
                MediaDetails::size($this->file->size),
                $this->file->folder === null ? null : self::text('sub.folder', ['folder' => $this->file->folder]),
            ])),
        };
    }

    /**
     * What the last check of an address found, only once it was checked.
     */
    public function check(): ?string
    {
        $word = match ($this->standing) {
            LinkStanding::Works => 'works',
            LinkStanding::Broken => 'broken',
            LinkStanding::CannotCheck => 'cannot_check',
            default => null,
        };

        if ($this->kind !== LinkKind::Address || $this->checkedAt === null || $word === null) {
            return null;
        }

        $speed = $this->standing === LinkStanding::Works && $this->responseMs !== null
            ? self::text('check.speed', ['seconds' => number_format($this->responseMs / 1000, 1, self::text('decimal'), '')])
            : null;

        return implode(' · ', array_filter([
            self::text('check.'.$word),
            $speed,
            self::text('check.checked', ['day' => Day::ago($this->checkedAt, Locale::launcher())]),
        ]));
    }

    /**
     * The name of a strip: the name of its type, with its summary when another strip of the page has the same name.
     *
     * @param  list<LinkTargetStrip>  $strips
     */
    public static function nameOfStrip(LinkTargetStrip $strip, array $strips): string
    {
        $same = count(array_filter($strips, static fn (LinkTargetStrip $other): bool => $other->label === $strip->label));

        return $same > 1 && $strip->summary !== null && $strip->summary !== ''
            ? self::text('strips.name', ['label' => $strip->label, 'summary' => Emphasis::plain($strip->summary)])
            : $strip->label;
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __(self::TEXTS.$key, $replace, Locale::launcher());
    }
}
