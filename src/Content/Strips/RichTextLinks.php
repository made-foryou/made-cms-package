<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips;

use Closure;
use Dom\Element;
use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\LinkPlace;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkTextSource;
use Made\CmsPackage\Content\Strips\Fields\Link;

/**
 * The links inside rich text: the one place that reads an <a> as the value a link field holds, and writes it again.
 *
 * A link is stored as <a data-cms-link="7">, a destination of the site (cms_links), with how it opens here only when
 * that differs: data-cms-new-tab="true" or "false", and data-cms-rel with its values, empty for none. The side panel,
 * a seeder or an import gives a page as <a data-cms-page="12">, a strip on it as
 * <a data-cms-page="12" data-cms-strip-id="…">, a document of the media library as <a data-cms-file="5"> and anything
 * else by its address, <a href="…">. The attributes always come in one order, so
 * the same link is always the same text. A visitor only gets the address, and the target and rel it opens with.
 */
final readonly class RichTextLinks
{
    /** The attributes of a link as it is stored and as the side panel gets and sends it. */
    public const array STORED = ['href', 'data-cms-link', 'data-cms-page', 'data-cms-strip-id', 'data-cms-file', 'data-cms-new-tab', 'data-cms-rel'];

    /** The attributes of a link a visitor gets. */
    public const array RENDERED = ['href', 'target', 'rel'];

    /**
     * The links in a text, in order, each with its words on one line.
     *
     * @return list<array{value: array<string, mixed>, text: string}>
     */
    public static function in(string $html): array
    {
        if (! self::mayHold($html)) {
            return [];
        }

        $links = [];

        (new RichTextParser(links: static function (Element $link) use (&$links): ?array {
            $value = self::valueOf($link);

            if ($value === null) {
                return null;
            }

            $links[] = ['value' => $value, 'text' => trim((string) preg_replace('/\s+/u', ' ', $link->textContent ?? ''))];

            return self::attributes($value);
        }))->parse($html);

        return $links;
    }

    /**
     * The places of the links in a text: "tekst.7.2" is the second link to destination 7, so a link keeps its place
     * when another one comes before it. A link that is no destination yet counts under 0.
     *
     * @param  string  $path  the path of the text in its strip
     * @return list<LinkPlace>
     */
    public static function places(string $html, string $path): array
    {
        $places = [];
        $counts = [];

        foreach (self::in($html) as $link) {
            $id = is_int($link['value']['link'] ?? null) ? $link['value']['link'] : 0;
            $counts[$id] = ($counts[$id] ?? 0) + 1;
            $places[] = new LinkPlace("{$path}.{$id}.{$counts[$id]}", $link['value'], $link['text'], LinkTextSource::Text);
        }

        return $places;
    }

    /**
     * The path of the text a place of places() is in.
     */
    public static function pathOfText(string $place): string
    {
        return implode('.', array_slice(explode('.', $place), 0, -2));
    }

    /**
     * Whether a text can hold a link at all, so a text without one is never read for them.
     */
    public static function mayHold(string $html): bool
    {
        return stripos($html, '<a') !== false;
    }

    /**
     * What the parser does with a link of the text: it gets what the map makes of its value, or becomes its words
     * when that is null. A link without a destination becomes its words too.
     *
     * @param  Closure(array<string, mixed>): (array<mixed>|null)  $map
     * @return Closure(Element): (array<string, string>|null)
     */
    public static function mapped(Closure $map): Closure
    {
        return static function (Element $link) use ($map): ?array {
            $value = self::valueOf($link);
            $value = $value === null ? null : $map($value);

            return $value === null ? null : self::attributes($value);
        };
    }

    /**
     * What the parser makes of a link for a visitor: the address of its destination and how it opens, as a link field
     * renders it (Link::rendered()), or its words when a visitor cannot open it. An address that can be no
     * destination, such as "lid-worden" without its slash from an import, stays as it was written.
     *
     * @return Closure(Element): (array<string, string>|null)
     */
    public static function rendered(?LinkDestinations $links): Closure
    {
        return static function (Element $link) use ($links): ?array {
            $value = self::valueOf($link);
            $rendered = Link::rendered($value, $links);

            if ($rendered !== null) {
                return array_filter($rendered, static fn (?string $attribute): bool => $attribute !== null);
            }

            return is_string($value['url'] ?? null) ? ['href' => $value['url']] : null;
        };
    }

    /**
     * The value of a link as a link field takes it: its destination, else its page (with the strip on it), its file or
     * its address, with how it opens here. Null for an <a> that goes nowhere.
     *
     * @return array{link?: int, page?: int, strip?: string, file?: int, url?: string, new_tab?: bool, rel?: list<string>}|null
     */
    private static function valueOf(Element $link): ?array
    {
        $destination = self::idIn($link, 'data-cms-link');
        $page = self::idIn($link, 'data-cms-page');
        $strip = $link->getAttribute('data-cms-strip-id') ?? '';
        $file = self::idIn($link, 'data-cms-file');
        $address = $link->getAttribute('href') ?? '';

        $target = match (true) {
            $destination !== null => ['link' => $destination],
            $page !== null && $strip !== '' => ['page' => $page, 'strip' => $strip],
            $page !== null => ['page' => $page],
            $file !== null => ['file' => $file],
            $address !== '' => ['url' => $address],
            default => null,
        };

        if ($target === null) {
            return null;
        }

        $newTab = $link->getAttribute('data-cms-new-tab');

        if ($newTab === 'true' || $newTab === 'false') {
            $target['new_tab'] = $newTab === 'true';
        }

        if ($link->hasAttribute('data-cms-rel')) {
            $target['rel'] = Link::relIn(explode(' ', $link->getAttribute('data-cms-rel') ?? ''));
        }

        return $target;
    }

    private static function idIn(Element $link, string $attribute): ?int
    {
        $id = $link->getAttribute($attribute) ?? '';

        return ctype_digit($id) ? (int) $id : null;
    }

    /**
     * The attributes that write a link value, in their one order; an email and a phone number as their address.
     *
     * @param  array<mixed>  $value
     * @return array<string, string>
     */
    private static function attributes(array $value): array
    {
        $attributes = [];

        if (is_int($value['link'] ?? null)) {
            $attributes['data-cms-link'] = (string) $value['link'];
        } elseif (is_int($value['page'] ?? null)) {
            $attributes['data-cms-page'] = (string) $value['page'];

            if (is_string($value['strip'] ?? null)) {
                $attributes['data-cms-strip-id'] = $value['strip'];
            }
        } elseif (is_int($value['file'] ?? null)) {
            $attributes['data-cms-file'] = (string) $value['file'];
        } elseif (is_string($value['url'] ?? null)) {
            $attributes['href'] = $value['url'];
        } else {
            $attributes['href'] = (string) LinkTarget::from($value)?->href();
        }

        if (is_bool($value['new_tab'] ?? null)) {
            $attributes['data-cms-new-tab'] = $value['new_tab'] ? 'true' : 'false';
        }

        if (is_array($value['rel'] ?? null)) {
            $attributes['data-cms-rel'] = implode(' ', Link::relIn($value['rel']));
        }

        return $attributes;
    }
}
