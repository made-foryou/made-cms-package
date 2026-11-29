<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips\Fields;

use Closure;
use Illuminate\Support\Arr;
use Made\CmsPackage\Content\Data\LinkPlace;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\MediaFiles;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Enums\LinkTextSource;
use Made\CmsPackage\Content\Models\Link as LinkDestination;
use Made\CmsPackage\Content\Models\Page;

/**
 * A link to a destination of the site (cms_links), stored as {"link": id}, with how it opens here when that differs
 * from the default of the destination: {"link": id, "new_tab": true, "rel": ["nofollow"]}.
 *
 * It takes a destination as {"page": id}, {"url": "…"} (http(s), mailto, tel, a path on the site or an anchor),
 * {"email": "…", "subject": "…"} or {"tel": "…"}; ResolveLinks makes it a destination when the page is saved. A page
 * keeps working when its path changes.
 */
final class Link extends Field
{
    /** The keys a link may hold: one destination, and how it opens here. */
    public const string SHAPE = 'array:page,url,email,subject,tel,link,new_tab,rel';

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

    public function render(mixed $value, ?MediaFiles $media = null): ?string
    {
        return self::resolve($value);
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

            $given = array_keys(Arr::only($target, ['page', 'url', 'email', 'tel']));

            if (count($given) !== 1 || (array_key_exists('subject', $target) && $given !== ['email'])) {
                $fail(self::message('link'));

                return;
            }

            if (LinkTarget::from($target) === null || ($given === ['page'] && ! self::pageExists($target['page']))) {
                $fail(self::message(match ($given[0]) {
                    'page' => 'link_page',
                    'url' => 'link_url',
                    'email' => 'link_email',
                    default => 'link_phone',
                }));
            }
        };
    }

    /**
     * Stores a destination in one form (a page by its id, anything else as its address) and how it opens here: a new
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
     * The url of a stored link: a page as the current path of its address, an address as it is.
     * A page a visitor cannot open (gone, not published, without an address) has no url, and neither has an address
     * the validation would refuse, such as a script that reached the database another way (a seeder, an import).
     */
    public static function resolve(mixed $value): ?string
    {
        if (! is_array($value)) {
            return null;
        }

        $page = $value['page'] ?? null;

        if (is_int($page) || (is_string($page) && ctype_digit($page))) {
            return Page::query()->published()->whereKey((int) $page)->first()?->route?->path;
        }

        $url = $value['url'] ?? null;

        return LinkTarget::isAddress($url) ? $url : null;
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
            $given = $value['rel'];
            $options['rel'] = array_values(array_map(
                static fn (LinkRel $rel): string => $rel->value,
                array_filter(LinkRel::cases(), static fn (LinkRel $rel): bool => in_array($rel->value, $given, true)),
            ));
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

    private static function pageExists(mixed $page): bool
    {
        if (! is_int($page) && ! (is_string($page) && ctype_digit($page))) {
            return false;
        }

        return Page::query()->whereKey((int) $page)->exists();
    }

    private static function message(string $key): string
    {
        return (string) __('made-cms-package::strips.validation.'.$key);
    }
}
