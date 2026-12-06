<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageTags;
use Made\CmsPackage\Content\Data\TagSummary;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

final class ListPageTags
{
    use AsAction;

    /**
     * The tags of the pages that are not deleted, read once for a whole screen: every tag in use with its count of
     * pages, and per page its tags, both in the order of the names.
     */
    public function handle(): PageTags
    {
        $tags = Tag::query()->inUse()->withPageCounts()->inNameOrder()->get(['id', 'name']);
        $order = array_flip($tags->pluck('id')->map(intval(...))->all());
        $pages = [];

        foreach (PageTag::query()->ofPagesNotDeleted()->orderBy('page_id')->orderBy('tag_id')->get(['page_id', 'tag_id']) as $row) {
            $pages[$row->page_id][] = $row->tag_id;
        }

        foreach ($pages as $page => $ids) {
            usort($ids, static fn (int $a, int $b): int => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX));
            $pages[$page] = $ids;
        }

        return new PageTags(
            array_values($tags->map(static fn (Tag $tag): TagSummary => new TagSummary($tag->id, $tag->name, (int) $tag->getAttribute('pages_count')))->all()),
            $pages,
        );
    }
}
