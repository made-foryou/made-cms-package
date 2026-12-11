<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\AltRow;
use Made\CmsPackage\Content\Data\AltRows;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaUsage;

final class ListAltRows
{
    use AsAction;

    /**
     * Every image with how its alt text stands (MeasureAltText) and the pages it is on, in the order of the priority:
     * the images on the most pages first, then by the place of their first page in menu order (an article right after
     * the overview it is under), then the newest; the images on no page last. The one place for that order, so a
     * priority of its own (visitors, later) replaces only this. A page and an article count in every version (the
     * draft, the published strips, the share image, the photo); a page in the bin does not.
     */
    public function handle(): AltRows
    {
        $order = [];
        $titles = [];
        $collections = [];

        foreach (ListPages::run(articles: true)->flatten() as $index => $node) {
            $order[$node->id] = $index;
            $titles[$node->id] = $node->title;
            $collections[$node->id] = $node->collection;
        }

        $rows = [];

        foreach (Media::query()->images()->with('usages:id,media_id,page_id')->get(['id', 'kind', 'name', 'alt', 'decorative', 'described_at']) as $media) {
            $pages = array_values(array_unique(array_filter(
                $media->usages->map(static fn (MediaUsage $usage): int => $usage->page_id)->all(),
                static fn (int $page): bool => isset($order[$page]),
            )));
            usort($pages, static fn (int $a, int $b): int => $order[$a] <=> $order[$b]);

            $rows[] = new AltRow(
                id: $media->id,
                name: $media->name,
                alt: $media->alt,
                standing: MeasureAltText::run($media),
                pages: $pages,
                firstPage: $pages === [] ? null : $titles[$pages[0]],
                describedAt: $media->described_at,
                firstPageCollection: $pages === [] ? null : $collections[$pages[0]],
            );
        }

        usort($rows, static fn (AltRow $a, AltRow $b): int => count($b->pages) <=> count($a->pages)
            ?: ($a->pages === [] ? 0 : $order[$a->pages[0]] <=> $order[$b->pages[0]])
            ?: $b->id <=> $a->id);

        return new AltRows($rows);
    }
}
