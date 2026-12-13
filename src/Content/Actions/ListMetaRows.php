<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\MetaRow;
use Made\CmsPackage\Content\Data\MetaRows;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Models\Page;

final class ListMetaRows
{
    use AsAction;

    /**
     * Every page in menu order (ListPages, the pages outside the menu included) with how it does in Google
     * (MeasurePageMeta), the pages read once more with only what that measure needs; then the articles of the
     * collections, newest first, read once with what the description Google gets of them needs.
     */
    public function handle(): MetaRows
    {
        $tree = ListPages::run();
        $pages = Page::query()->inTree()->forMeta()->get()->keyBy('id');
        $rows = [];

        foreach ($tree->flatten() as $node) {
            $page = $pages->get($node->id);

            if ($page instanceof Page) {
                $rows[] = new MetaRow($node->id, $node->title, $node->path, MeasurePageMeta::run($page));
            }
        }

        foreach (Page::query()->articles()->forArticleMeta()->newestFirst()->get() as $article) {
            $rows[] = new MetaRow(
                $article->id,
                $article->title,
                $article->route === null ? null : PagePath::fromString($article->route->path),
                MeasurePageMeta::run($article),
                $article->collection,
                ArticleState::takenOff($article->status, $article->dated_at),
            );
        }

        return new MetaRows($tree, $rows);
    }
}
