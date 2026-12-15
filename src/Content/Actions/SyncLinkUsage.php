<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\Eloquent\Collection;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkPlace;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Data\Strip;
use Made\CmsPackage\Content\Enums\LinkTextSource;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\RichTextLinks;
use Made\CmsPackage\Content\Strips\StripTypes;

/**
 * @phpstan-type Place array{link_id: int, page_id: int, version: string, strip_id: string, strip_type: string, field: string, text: string|null, text_source: string, deviates: bool}
 */
final class SyncLinkUsage
{
    use AsAction;

    /** The length of cms_link_usages.text: the summary of a card can be longer. */
    private const int TEXT_LENGTH = 255;

    public function __construct(
        private readonly StripTypes $types,
    ) {}

    /**
     * Brings the rows of a page in cms_link_usages in step with its strips: a row for every place a destination is
     * linked to ({"link": id}) in the published strips, and in the draft while there is one, with the text it has
     * there and whether it differs from its destination. A hidden strip counts, a deleted page too. The fields say
     * which values are links (StripType::linkPlaces()); a link that is no destination yet (ResolveLinks makes it one)
     * or one that is not there gets no row. A strip whose type left the catalogue keeps the places its rows know, with
     * the destination its values hold there and the text the row had. Only what changed is written.
     *
     * The caller holds the row of the page locked (ChangeDraft, RebuildLinks), so two changes never write the rows of
     * a page at the same time.
     */
    public function handle(Page $page): void
    {
        $stored = LinkUsage::query()->onPage($page)->get();

        $wanted = $this->places($page, UsageVersion::Published, PageStrips::fromArray($page->strips), $stored);

        if ($page->draft_strips !== null) {
            $wanted = [...$wanted, ...$this->places($page, UsageVersion::Draft, PageStrips::fromArray($page->draft_strips), $stored)];
        }

        $wanted = self::thatExist($wanted);
        $stale = [];

        foreach ($stored as $usage) {
            $key = self::key($usage->version->value, $usage->strip_id, $usage->field);
            $place = $wanted[$key] ?? null;

            if ($place !== null && $place === self::placeOf($usage)) {
                unset($wanted[$key]);

                continue;
            }

            $stale[] = $usage->id;
        }

        if ($stale !== []) {
            LinkUsage::query()->whereKey($stale)->delete();
        }

        if ($wanted !== []) {
            LinkUsage::query()->insert(array_values($wanted));
        }
    }

    /**
     * @param  Collection<int, LinkUsage>  $stored
     * @return array<string, Place>
     */
    private function places(Page $page, UsageVersion $version, PageStrips $strips, Collection $stored): array
    {
        $places = [];

        foreach ($strips->strips as $strip) {
            $links = $this->types->has($strip->type)
                ? $this->types->find($strip->type)->linkPlaces($strip->values)
                : self::unreadable($stored, $strip);

            foreach ($links as $link) {
                $id = $link->value['link'] ?? null;

                if (! is_numeric($id)) {
                    continue;
                }

                $places[self::key($version->value, $strip->id, $link->path)] = [
                    'link_id' => (int) $id,
                    'page_id' => $page->id,
                    'version' => $version->value,
                    'strip_id' => $strip->id,
                    'strip_type' => $strip->type,
                    'field' => $link->path,
                    'text' => $link->text === null ? null : mb_substr($link->text, 0, self::TEXT_LENGTH),
                    'text_source' => $link->source->value,
                    'deviates' => array_key_exists('new_tab', $link->value) || array_key_exists('rel', $link->value),
                ];
            }
        }

        return $places;
    }

    /**
     * The links of a strip whose type left the catalogue: at every place its rows in either version know, the value
     * its values hold there, with the text the row had. A text gives all its links (RichTextLinks), since their places
     * follow from the text. Such a strip cannot change while its type is gone, but publishing hands the values of its
     * draft to the published version.
     *
     * @param  Collection<int, LinkUsage>  $stored
     * @return list<LinkPlace>
     */
    private static function unreadable(Collection $stored, Strip $strip): array
    {
        $links = [];

        foreach ($stored as $usage) {
            if ($usage->strip_id !== $strip->id || $usage->strip_type !== $strip->type || isset($links[$usage->field])) {
                continue;
            }

            if ($usage->text_source === LinkTextSource::Text) {
                $path = RichTextLinks::pathOfText($usage->field);
                $text = $strip->valueAt($path);

                foreach (is_string($text) ? RichTextLinks::places($text, $path) : [] as $place) {
                    $links[$place->path] = $place;
                }

                continue;
            }

            $value = $strip->valueAt($usage->field);

            if (is_array($value)) {
                $links[$usage->field] = new LinkPlace($usage->field, $value, $usage->text, $usage->text_source);
            }
        }

        return array_values($links);
    }

    /**
     * The places whose destination is there.
     *
     * @param  array<string, Place>  $places
     * @return array<string, Place>
     */
    private static function thatExist(array $places): array
    {
        $ids = array_values(array_unique(array_column($places, 'link_id')));

        if ($ids === []) {
            return [];
        }

        $known = array_flip(Link::query()->whereKey($ids)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all());

        return array_filter($places, static fn (array $place): bool => isset($known[$place['link_id']]));
    }

    /**
     * A stored row in the form of a wanted place, to compare them.
     *
     * @return Place
     */
    private static function placeOf(LinkUsage $usage): array
    {
        return [
            'link_id' => $usage->link_id,
            'page_id' => $usage->page_id,
            'version' => $usage->version->value,
            'strip_id' => $usage->strip_id,
            'strip_type' => $usage->strip_type,
            'field' => $usage->field,
            'text' => $usage->text,
            'text_source' => $usage->text_source->value,
            'deviates' => $usage->deviates,
        ];
    }

    private static function key(string $version, string $stripId, string $field): string
    {
        return "{$version}\0{$stripId}\0{$field}";
    }
}
