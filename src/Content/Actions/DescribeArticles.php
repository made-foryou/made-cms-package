<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\Eloquent\Collection;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\ArticleDescription;
use Made\CmsPackage\Content\Data\ArticleSummary;
use Made\CmsPackage\Content\Data\CategoryDescription;
use Made\CmsPackage\Content\Data\MediaFiles;
use Made\CmsPackage\Content\Data\OverviewPage;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Page;

final class DescribeArticles
{
    use AsAction;

    /**
     * A word: what stands between spaces and holds a letter or a number, so "19.30" and "auto's" are one and a dash
     * is none.
     */
    private const string WORD = '/\S*[\p{L}\p{N}]\S*/u';

    /**
     * Articles as the site shows them, in the order given: the one place that describes an article (DescribeArticle
     * hands its one article here). Each has its title, its address, the moment it first appeared, its author (an
     * editor id, none when visitors do not see the name), its photo as an Image field renders it, its summary, the
     * number of words of its running text, from which the site works out the time it takes to read, and the page it
     * hangs under and its category. Without a summary of its own an article shows the opening of its text, in as many
     * characters as a summary takes. The addresses, the pages above, the photos and the categories are read at once,
     * however many articles there are.
     *
     * The text is the published version, also in the edit mode: a list shows what visitors see, never the drafts of
     * the articles in it. Only the article the request serves follows the edit mode (followEditMode, PickStripVersion).
     *
     * @param  list<Page>  $pages
     * @return list<ArticleDescription>
     *
     * @throws NotAnArticle when one of the pages is a page of the tree
     * @throws MediaDiskNotUsable when an article has a photo and the media disk gives no url a visitor can open
     */
    public function handle(array $pages, bool $followEditMode = false): array
    {
        foreach ($pages as $page) {
            if ($page->collection === null) {
                throw NotAnArticle::for($page);
            }
        }

        if ($pages === []) {
            return [];
        }

        (new Collection($pages))->loadMissing(['route', 'parent.route']);
        $photos = FindMedia::run(array_values(array_filter(array_map(fn (Page $page): ?int => $page->photo_id, $pages))));
        $categories = DescribeCategories::run(array_map(fn (Page $page): ?int => $page->category_id, $pages));

        return array_map(fn (Page $page): ArticleDescription => self::describe($page, $photos, $categories, $followEditMode), $pages);
    }

    /**
     * @param  array<int, CategoryDescription>  $categories
     */
    private static function describe(Page $page, MediaFiles $photos, array $categories, bool $followEditMode): ArticleDescription
    {
        $strips = $followEditMode ? PickStripVersion::run($page) : PageStrips::fromArray($page->strips);

        return new ArticleDescription(
            id: $page->id,
            title: $page->title,
            path: self::path($page),
            datedAt: $page->dated_at,
            authorId: $page->author_shown ? $page->author_id : null,
            photo: $page->photo_id === null ? null : $photos->image($page->photo_id)?->image(),
            summary: $page->summary ?? TakeOpeningSentences::run($strips, ArticleSummary::maxLength()),
            words: self::words($strips),
            featured: $page->featured,
            category: $page->category_id === null ? null : $categories[$page->category_id] ?? null,
            overview: $page->parent === null ? null : new OverviewPage(
                id: $page->parent->id,
                title: $page->parent->title,
                path: self::path($page->parent),
                status: $page->parent->status,
            ),
        );
    }

    private static function path(Page $page): ?PagePath
    {
        return $page->route === null ? null : PagePath::fromString($page->route->path);
    }

    private static function words(PageStrips $strips): int
    {
        $words = 0;

        foreach (ListShownStrips::run($strips) as $shown) {
            foreach ($shown->type->prose($shown->strip->values) as $text) {
                $words += (int) preg_match_all(self::WORD, $text);
            }
        }

        return $words;
    }
}
