<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\GoogleRobotsRules;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\SitemapRow;
use Made\CmsPackage\Content\Data\SitemapRows;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Enums\NotShownInGoogle;
use Made\CmsPackage\Content\Enums\SitemapStanding;
use Made\CmsPackage\Content\Models\Page;

final class ListSitemapRows
{
    use AsAction;

    /**
     * Every page in menu order (ListPages, the pages outside the menu included) with its place in the sitemap of the
     * route group with this prefix (SitemapStanding), the pages read once more with only what that place needs; then the
     * articles of the collections apart, newest first, read once with their addresses.
     */
    public function handle(string $prefix): SitemapRows
    {
        $tree = ListPages::run();
        $pages = Page::query()->inTree()->forSitemap()->get()->keyBy('id');
        $rules = ListGoogleRobotsRules::run();
        $rows = [];

        foreach ($tree->flatten() as $node) {
            $page = $pages->get($node->id);

            if (! $page instanceof Page) {
                continue;
            }

            $rows[] = new SitemapRow($node->id, $node->title, $node->path, $node->depth, $page->published_at, self::standing($page, $node->path, $prefix, $rules));
        }

        $articles = [];

        foreach (Page::query()->articles()->forSitemap()->with('route')->newestFirst()->get() as $article) {
            $path = $article->route === null ? null : PagePath::fromString($article->route->path);

            $articles[] = new SitemapRow(
                $article->id,
                $article->title,
                $path,
                0,
                $article->published_at,
                self::standing($article, $path, $prefix, $rules),
                $article->collection,
                ArticleState::takenOff($article->status, $article->dated_at),
            );
        }

        return new SitemapRows($tree, $rows, $articles);
    }

    private static function standing(Page $page, ?PagePath $path, string $prefix, GoogleRobotsRules $rules): SitemapStanding
    {
        return SitemapStanding::of(
            NotShownInGoogle::of($page->status, $page->hidden, $page->indexable),
            $page->in_sitemap,
            $path === null ? null : SitePrefixes::path($prefix, $path->value),
            $rules,
        );
    }
}
