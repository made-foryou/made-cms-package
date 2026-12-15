<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\JsonResponse;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkTargetDescription;
use Made\CmsPackage\Content\Data\LinkTargetPlace;
use Made\CmsPackage\Content\Data\LinkTargetStrip;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Enums\LinkScope;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Enums\StripPresence;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\MediaDetails;

/**
 * What the picker of a link and the button of a Link field say of a destination (design 11.3–11.5): the destination
 * a link to it becomes, its words on the button, the switches of "Voor deze plek" with the default and what this
 * place chose, the check of an address and the other pages an address, an email, a phone number or a file stands on.
 */
final class LinkTargetResponse
{
    private const string TEXTS = 'made-cms-package::cms.edit.link_target.';

    /**
     * @param  bool|null  $newTab  how the place opens it, where it has its own
     * @param  list<LinkRel>|null  $rel  the rel of the place, where it has its own
     */
    public static function describe(LinkTargetDescription $description, ?bool $newTab, ?array $rel): JsonResponse
    {
        $defaults = $description->defaults;
        $options = self::optionsOf($description);
        $chosen = new LinkOptions(
            $options === [] ? $defaults->newTab : ($newTab ?? $defaults->newTab),
            $description->target->kind === LinkKind::Address ? ($rel ?? $defaults->rel) : $defaults->rel,
        );
        $differs = $chosen != $defaults;

        return self::json([
            'target' => $description->target->fields(),
            'kind' => self::kindOf($description),
            'icon' => $description->target->kind === LinkKind::Strip ? 'strip' : self::kindOf($description),
            'href' => $description->href,
            'button' => [
                'title' => self::titleOf($description),
                'sub' => self::subOf($description),
                'line' => self::lineOf($description, $chosen, $differs),
            ],
            'options' => $options,
            'defaults' => self::optionsArray($defaults),
            'chosen' => self::optionsArray($chosen),
            'differs' => $differs,
            'default_text' => self::defaultText($description, $options),
            'check' => self::checkOf($description),
            'elsewhere' => self::elsewhereOf($description),
            'strips' => self::stripsOf($description),
            'strips_title' => $description->strips === [] || $description->page === null
                ? null
                : self::text('strips.title', ['page' => Emphasis::plain($description->page->title)]),
        ]);
    }

    /**
     * What is not a destination (yet): the picker keeps what it showed.
     */
    public static function none(): JsonResponse
    {
        return self::json(['target' => null]);
    }

    private static function kindOf(LinkTargetDescription $description): string
    {
        return match ($description->target->kind) {
            LinkKind::Page, LinkKind::Strip => $description->page?->article === true ? 'article' : 'page',
            LinkKind::Address => 'address',
            LinkKind::Email => 'email',
            LinkKind::Phone => 'phone',
            LinkKind::File => 'file',
        };
    }

    /**
     * The switches of "Voor deze plek": a new tab for a page, a strip, an address and a file, the rel only for an address.
     *
     * @return list<string>
     */
    private static function optionsOf(LinkTargetDescription $description): array
    {
        return match ($description->target->kind) {
            LinkKind::Page, LinkKind::Strip => $description->page === null ? [] : ['new_tab'],
            LinkKind::File => $description->file === null ? [] : ['new_tab'],
            LinkKind::Address => ['new_tab', ...array_map(static fn (LinkRel $rel): string => $rel->value, LinkRel::cases())],
            LinkKind::Email, LinkKind::Phone => [],
        };
    }

    private static function titleOf(LinkTargetDescription $description): string
    {
        $target = $description->target;

        return match ($target->kind) {
            LinkKind::Page => $description->page === null ? self::text('gone') : Emphasis::plain($description->page->title),
            LinkKind::Strip => match (true) {
                $description->page === null => self::text('gone'),
                $description->strip === null => self::text('strip_gone'),
                default => self::text('title_strip', ['page' => Emphasis::plain($description->page->title), 'strip' => self::nameOf($description->strip, $description->strips)]),
            },
            LinkKind::Address => (string) preg_replace('~^https?://(www\.)?~i', '', (string) $target->url),
            LinkKind::Email => (string) $target->email,
            LinkKind::Phone => (string) $target->phone,
            LinkKind::File => $description->file === null ? self::text('gone') : $description->file->name.'.'.$description->file->extension,
        };
    }

    private static function subOf(LinkTargetDescription $description): string
    {
        $target = $description->target;
        $page = $description->page;

        return match ($target->kind) {
            LinkKind::Page => match (true) {
                $page === null => self::text('gone_sub'),
                $page->path === null || $description->standing === LinkStanding::InBin => self::text('sub.in_bin'),
                default => self::text('sub.'.($page->article ? 'article' : 'page').($description->standing === LinkStanding::Draft ? '_draft' : ''), ['path' => $page->path->value]),
            },
            LinkKind::Strip => match (true) {
                $page === null || $description->strip === null => self::text('gone_sub'),
                $page->path === null || $description->standing === LinkStanding::InBin => self::text('sub.in_bin'),
                default => self::text(match ($description->standing) {
                    LinkStanding::Draft => 'sub.strip_draft',
                    LinkStanding::Hidden => 'sub.strip_hidden',
                    default => $page->article ? 'sub.article_strip' : 'sub.strip',
                }, ['path' => $page->path->value.'#'.$description->strip->anchor]),
            },
            LinkKind::Address => implode(' · ', array_filter([
                self::text(LinkScope::of($target->kind, $target->url) === LinkScope::Elsewhere ? 'sub.elsewhere' : 'sub.site'),
                $description->pages > 0 ? self::choice('sub.others', $description->pages) : null,
            ])),
            LinkKind::Email => $target->subject === null ? self::text('sub.email') : self::text('sub.email_subject', ['subject' => $target->subject]),
            LinkKind::Phone => self::text('sub.phone'),
            LinkKind::File => $description->file === null ? self::text('gone_sub') : implode(' · ', array_filter([
                self::text('sub.file'),
                $description->file->extension,
                MediaDetails::size($description->file->size),
                $description->file->folder === null ? null : self::text('sub.folder', ['folder' => $description->file->folder]),
            ])),
        };
    }

    private static function lineOf(LinkTargetDescription $description, LinkOptions $chosen, bool $differs): string
    {
        return match ($description->target->kind) {
            LinkKind::Email => self::text('line.email'),
            LinkKind::Phone => self::text('line.phone'),
            LinkKind::Page, LinkKind::Strip, LinkKind::Address, LinkKind::File => self::optionsOf($description) === []
                ? ''
                : self::text($chosen->newTab ? 'line.new_tab' : 'line.same_tab').($differs ? ' '.self::text('line.differs') : ''),
        };
    }

    /**
     * @param  list<string>  $options
     */
    private static function defaultText(LinkTargetDescription $description, array $options): ?string
    {
        if ($options === []) {
            return null;
        }

        $defaults = $description->defaults;
        $tab = self::text($defaults->newTab ? 'tab.new' : 'tab.same');

        if ($description->target->kind !== LinkKind::Address) {
            return self::text('default', ['tab' => $tab]);
        }

        $rel = $defaults->rel === [] ? self::text('rel_none') : self::text('rel_some', ['rel' => implode(', ', $defaults->relValues())]);

        return self::text('default_rel', ['tab' => $tab, 'rel' => $rel]);
    }

    /**
     * What the last check of an address found, only once it was checked.
     *
     * @return array{text: string, state: string}|null
     */
    private static function checkOf(LinkTargetDescription $description): ?array
    {
        $word = match ($description->standing) {
            LinkStanding::Works => 'works',
            LinkStanding::Broken => 'broken',
            LinkStanding::CannotCheck => 'cannot_check',
            default => null,
        };

        if ($description->target->kind !== LinkKind::Address || $description->checkedAt === null || $word === null) {
            return null;
        }

        $locale = app()->getLocale();
        $speed = $description->standing === LinkStanding::Works && $description->responseMs !== null
            ? self::text('check.speed', ['seconds' => number_format($description->responseMs / 1000, 1, self::text('decimal'), '')])
            : null;

        return [
            'text' => implode(' · ', array_filter([
                self::text('check.'.$word),
                $speed,
                self::text('check.checked', ['day' => Day::ago($description->checkedAt, $locale)]),
            ])),
            'state' => $description->standing->value,
        ];
    }

    /**
     * The other pages an address, an email, a phone number or a file stands on, with the text of the link at each place.
     *
     * @return array{text: string, places: list<array{title: string, text: string|null}>, more: string|null}|null
     */
    private static function elsewhereOf(LinkTargetDescription $description): ?array
    {
        if (in_array($description->target->kind, [LinkKind::Page, LinkKind::Strip], true) || $description->pages === 0) {
            return null;
        }

        $shown = count(array_unique(array_map(static fn (LinkTargetPlace $place): int => $place->pageId, $description->places)));
        $more = $description->pages - $shown;

        return [
            'text' => self::choice('elsewhere', $description->pages),
            'places' => array_map(static fn (LinkTargetPlace $place): array => [
                'title' => Emphasis::plain($place->pageTitle),
                'text' => $place->text === null || $place->text === '' ? null : self::text('place_text', ['text' => $place->text]),
            ], $description->places),
            'more' => $more > 0 ? self::choice('more', $more) : null,
        ];
    }

    /**
     * The strips of the page of a page or a strip destination as the picker offers them, with what a visitor finds of a
     * strip that is no plain choice.
     *
     * @return list<array{id: string, label: string, anchor: string}>
     */
    private static function stripsOf(LinkTargetDescription $description): array
    {
        return array_map(static fn (LinkTargetStrip $strip): array => [
            'id' => $strip->id,
            'label' => match ($strip->presence) {
                StripPresence::Draft => self::text('strips.draft', ['name' => self::nameOf($strip, $description->strips)]),
                StripPresence::Hidden => self::text('strips.hidden', ['name' => self::nameOf($strip, $description->strips)]),
                default => self::nameOf($strip, $description->strips),
            },
            'anchor' => $strip->anchor,
        ], $description->strips);
    }

    /**
     * The name of a strip: the name of its type, with its summary when another strip of the page has the same name.
     *
     * @param  list<LinkTargetStrip>  $strips
     */
    private static function nameOf(LinkTargetStrip $strip, array $strips): string
    {
        $same = count(array_filter($strips, static fn (LinkTargetStrip $other): bool => $other->label === $strip->label));

        return $same > 1 && $strip->summary !== null && $strip->summary !== ''
            ? self::text('strips.name', ['label' => $strip->label, 'summary' => Emphasis::plain($strip->summary)])
            : $strip->label;
    }

    /**
     * @return array{new_tab: bool, rel: list<string>}
     */
    private static function optionsArray(LinkOptions $options): array
    {
        return ['new_tab' => $options->newTab, 'rel' => $options->relValues()];
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __(self::TEXTS.$key, $replace);
    }

    private static function choice(string $key, int $count): string
    {
        return trans_choice(self::TEXTS.$key, $count, ['count' => $count]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function json(array $data): JsonResponse
    {
        $response = new JsonResponse($data);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
