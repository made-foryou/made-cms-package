<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\Eloquent\Collection;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkedPlace;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Content\Strips\StripTypes;

final class ListLinkPlaces
{
    use AsAction;

    public function __construct(
        private readonly StripTypes $types,
    ) {}

    /**
     * The places these rows hold, each once: the one rule for a place that is in the draft and in the published version
     * of a page. It has the text and the own choice of the draft, as the editor sees it, and says in which versions it
     * is. A place that links elsewhere in each version is a place of both destinations.
     *
     * The places come by the title of their page as an editor reads it, then in the order of the strips of its working
     * copy, a strip the draft took away last. How a place opens is read from its strip, only where the place chose for
     * itself; a choice that is the default of today does not differ. A strip whose type left the catalogue shows
     * nothing on the site, so its places count as following.
     *
     * @param  Collection<int, LinkUsage>  $usages  in the order they were stored
     * @return list<LinkedPlace>
     */
    public function handle(Collection $usages): array
    {
        $usages->loadMissing(['page', 'link']);
        $places = [];

        foreach ($usages as $usage) {
            if ($usage->page === null || $usage->link === null) {
                continue;
            }

            $key = "{$usage->page_id}\0{$usage->strip_id}\0{$usage->field}\0{$usage->link_id}";
            $places[$key][$usage->version->value] = $usage;
        }

        $strips = [];
        $listed = [];

        foreach ($places as $versions) {
            $usage = $versions[UsageVersion::Draft->value] ?? $versions[UsageVersion::Published->value] ?? null;
            $page = $usage?->page;
            $link = $usage?->link;

            if ($usage === null || $page === null || $link === null) {
                continue;
            }

            $strips[$page->id] ??= [
                UsageVersion::Draft->value => PageStrips::fromArray($page->draft_strips ?? []),
                UsageVersion::Published->value => PageStrips::fromArray($page->strips),
            ];
            $defaults = LinkOptions::fromColumns($link->new_tab, $link->nofollow, $link->sponsored, $link->ugc);
            $options = $usage->deviates ? $this->optionsOf($usage, $strips[$page->id][$usage->version->value] ?? null, $defaults) : $defaults;

            $listed[] = [
                [Emphasis::plain($page->title), $page->id, $this->position($usage, $page, $strips[$page->id]), $usage->id],
                new LinkedPlace(
                    linkId: $link->id,
                    pageId: $page->id,
                    pageTitle: $page->title,
                    pageCollection: $page->collection,
                    stripId: $usage->strip_id,
                    stripLabel: $this->types->has($usage->strip_type) ? $this->types->find($usage->strip_type)->label() : $usage->strip_type,
                    field: $usage->field,
                    text: $usage->text,
                    source: $usage->text_source,
                    vague: CheckLinkTextVague::run($usage->text, $usage->text_source),
                    options: $options,
                    differs: $options != $defaults,
                    inDraft: isset($versions[UsageVersion::Draft->value]),
                    inPublished: isset($versions[UsageVersion::Published->value]),
                    pageHasDraft: $page->draft_strips !== null,
                    pagePublished: $page->status === PageStatus::Published,
                ),
            ];
        }

        usort($listed, static fn (array $one, array $other): int => $one[0] <=> $other[0]);

        return array_column($listed, 1);
    }

    /**
     * The place of the strip in the working copy, after those the strips only the published version still has.
     *
     * @param  array<string, PageStrips>  $strips
     */
    private function position(LinkUsage $usage, Page $page, array $strips): int
    {
        $published = $strips[UsageVersion::Published->value];

        if ($page->draft_strips === null) {
            return $published->positionOf($usage->strip_id) ?? PHP_INT_MAX;
        }

        $draft = $strips[UsageVersion::Draft->value];
        $removed = $published->positionOf($usage->strip_id);

        return $draft->positionOf($usage->strip_id) ?? ($removed === null ? PHP_INT_MAX : count($draft->strips) + $removed);
    }

    /**
     * How a place with a choice of its own opens: what it chose, and the default for what it left.
     */
    private function optionsOf(LinkUsage $usage, ?PageStrips $strips, LinkOptions $defaults): LinkOptions
    {
        $strip = $strips?->find($usage->strip_id);

        if ($strip === null || ! $this->types->has($strip->type)) {
            return $defaults;
        }

        foreach ($this->types->find($strip->type)->linkPlaces($strip->values) as $place) {
            if ($place->path !== $usage->field) {
                continue;
            }

            $newTab = $place->value['new_tab'] ?? null;
            $rel = $place->value['rel'] ?? null;

            return new LinkOptions(
                is_bool($newTab) ? $newTab : $defaults->newTab,
                is_array($rel) ? array_values(array_filter(LinkRel::cases(), static fn (LinkRel $each): bool => in_array($each->value, $rel, true))) : $defaults->rel,
            );
        }

        return $defaults;
    }
}
