<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips\Fields;

use Closure;
use Illuminate\Support\Arr;
use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\LinkPlace;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\MediaFiles;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Enums\LinkTextSource;
use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Models\Link as LinkDestination;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

/**
 * A link to a destination of the site (cms_links), stored as {"link": id}, with how it opens here when that differs
 * from the default of the destination: {"link": id, "new_tab": true, "rel": ["nofollow"]}.
 *
 * It takes a destination as {"page": id}, {"url": "…"} (http(s), mailto, tel, a path on the site or an anchor),
 * {"email": "…", "subject": "…"}, {"tel": "…"} or {"file": id}, a document of the media library; ResolveLinks makes it
 * a destination when the page is saved. A page keeps working when its path changes, a file when it is replaced.
 */
final class Link extends Field
{
    /** The keys a link may hold: one destination, and how it opens here. */
    public const string SHAPE = 'array:page,strip,url,email,subject,tel,file,link,new_tab,rel';

    public static function make(string $key): self
    {
        return new self($key);
    }

    public function type(): string
    {
        return 'link';
    }

    public function rules(string $path): array
    {
        return [$path => [$this->presence(), self::SHAPE, self::target()]];
    }

    public function normalize(mixed $value): mixed
    {
        return self::normalizeTarget($value);
    }

    /**
     * @return array{href: string, target: string|null, rel: string|null}|null
     */
    public function render(mixed $value, ?MediaFiles $media = null, ?LinkDestinations $links = null): ?array
    {
        return self::rendered($value, $links);
    }

    public function linkPlaces(mixed $value, string $path, ?string $summary): array
    {
        if (! is_array($value)) {
            return [];
        }

        return [new LinkPlace($path, $value, $summary ?? $this->getLabel(), $summary === null ? LinkTextSource::Label : LinkTextSource::Summary)];
    }

    public function mapLinks(mixed $value, Closure $map): mixed
    {
        return is_array($value) ? $map($value) : $value;
    }

    /**
     * The rule that wants exactly one destination there is, and only the ways of opening there are.
     */
    public static function target(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_array($value)) {
                return;
            }

            if (! self::opensRightly($value)) {
                $fail(self::message('link_options'));

                return;
            }

            $target = array_filter(Arr::except($value, ['new_tab', 'rel']), static fn (mixed $part): bool => $part !== null);

            if (array_key_exists('link', $target)) {
                if (count($target) !== 1) {
                    $fail(self::message('link'));
                } elseif (! self::destinationExists($target['link'])) {
                    $fail(self::message('link_unknown'));
                }

                return;
            }

            $given = array_keys(Arr::only($target, LinkTarget::FIELDS));

            if (count($given) !== 1 || (array_key_exists('subject', $target) && $given !== ['email']) || (array_key_exists('strip', $target) && $given !== ['page'])) {
                $fail(self::message('link'));

                return;
            }

            $destination = LinkTarget::from($target);

            if ($destination === null || ! self::isThere($destination)) {
                $fail(self::message(match ($given[0]) {
                    'page' => array_key_exists('strip', $target) ? 'link_strip' : 'link_page',
                    'file' => 'link_file',
                    'url' => 'link_url',
                    'email' => 'link_email',
                    default => 'link_phone',
                }));
            }
        };
    }

    /**
     * Stores a destination in one form (a page and a file by their id, a strip by its page and its id, anything else as
     * its address) and how it opens here: a new
     * tab as true or false, the rel in the order of LinkRel, each once. What is no destination stays as it is, so the
     * validation can say what is wrong with it.
     */
    public static function normalizeTarget(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $options = self::normalizeOptions($value);

        if (isset($value['link']) && is_numeric($value['link'])) {
            return ['link' => (int) $value['link'], ...$options];
        }

        $target = LinkTarget::from(Arr::except($value, ['new_tab', 'rel']));

        return $target === null ? $value : [...$target->input(), ...$options];
    }

    /**
     * A stored link as a visitor gets it: where it goes, and how it opens there (a new tab with "noopener", and the
     * rel a search engine reads), from its destination unless the place differs. A link stored before it had a
     * destination renders as its destination would. Null for a destination a visitor cannot open (a page that is a
     * draft, gone or without an address, a strip the published page does not show, a file that left the library, a
     * destination that is not among the links), and for an address the
     * validation would refuse, such as a script that reached the database another way (a seeder, an import).
     *
     * @param  LinkDestinations|null  $links  the destinations of the page (FindLinks); a link renders as null without them, an address as it is
     * @return array{href: string, target: string|null, rel: string|null}|null
     */
    public static function rendered(mixed $value, ?LinkDestinations $links): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        if (isset($value['link']) && is_numeric($value['link'])) {
            $href = $links?->href((int) $value['link']);
            $defaults = $links?->defaults((int) $value['link']);
        } else {
            $target = LinkTarget::from(Arr::except($value, ['new_tab', 'rel']));
            $href = match ($target?->kind) {
                LinkKind::Page => $links?->pagePath((int) $target->pageId),
                LinkKind::Strip => $links?->stripPath((int) $target->pageId, (string) $target->stripId),
                LinkKind::File => $links?->fileUrl((int) $target->mediaId),
                default => $target?->href(),
            };
            $defaults = $target?->defaults();
        }

        if ($href === null || $defaults === null) {
            return null;
        }

        $options = self::normalizeOptions($value);
        $newTab = $options['new_tab'] ?? $defaults->newTab;
        $rel = [
            ...($newTab ? ['noopener'] : []),
            ...($options['rel'] ?? $defaults->relValues()),
        ];

        return ['href' => $href, 'target' => $newTab ? '_blank' : null, 'rel' => $rel === [] ? null : implode(' ', $rel)];
    }

    /**
     * What LinkRel knows of a rel, in its order and each once.
     *
     * @param  array<mixed>  $given
     * @return list<string>
     */
    public static function relIn(array $given): array
    {
        return array_values(array_map(
            static fn (LinkRel $rel): string => $rel->value,
            array_filter(LinkRel::cases(), static fn (LinkRel $rel): bool => in_array($rel->value, $given, true)),
        ));
    }

    /**
     * @param  array<mixed>  $value
     * @return array{new_tab?: bool, rel?: list<string>}
     */
    private static function normalizeOptions(array $value): array
    {
        $options = [];

        if (isset($value['new_tab'])) {
            $options['new_tab'] = filter_var($value['new_tab'], FILTER_VALIDATE_BOOLEAN);
        }

        if (is_array($value['rel'] ?? null)) {
            $options['rel'] = self::relIn($value['rel']);
        }

        return $options;
    }

    /**
     * Whether a new tab is true or false and the rel only holds what LinkRel knows.
     *
     * @param  array<mixed>  $value
     */
    private static function opensRightly(array $value): bool
    {
        $newTab = $value['new_tab'] ?? null;
        $rel = $value['rel'] ?? [];

        return ($newTab === null || in_array($newTab, [true, false, 0, 1, '0', '1'], true))
            && is_array($rel)
            && array_filter($rel, static fn (mixed $part): bool => ! is_string($part) || LinkRel::tryFrom($part) === null) === [];
    }

    private static function destinationExists(mixed $link): bool
    {
        return (is_int($link) || (is_string($link) && ctype_digit($link))) && LinkDestination::query()->whereKey((int) $link)->exists();
    }

    /**
     * Whether the page, the strip on its page (in either version) or the document a target goes to is there; any other
     * target needs nothing.
     */
    private static function isThere(LinkTarget $target): bool
    {
        return match ($target->kind) {
            LinkKind::Page => Page::query()->whereKey($target->pageId)->exists(),
            LinkKind::Strip => ($page = Page::query()->find($target->pageId)) !== null && PageStrips::ofBothVersions($page)->find((string) $target->stripId) !== null,
            LinkKind::File => Media::query()->ofKind(MediaKind::Document)->whereKey($target->mediaId)->exists(),
            default => true,
        };
    }

    private static function message(string $key): string
    {
        return (string) __('made-cms-package::strips.validation.'.$key);
    }
}
