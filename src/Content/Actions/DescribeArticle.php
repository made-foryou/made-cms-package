<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\ArticleDescription;
use Made\CmsPackage\Content\Data\ArticleSummary;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Page;

final class DescribeArticle
{
    use AsAction;

    /**
     * A word: what stands between spaces and holds a letter or a number, so "19.30" and "auto's" are one and a dash
     * is none.
     */
    private const string WORD = '/\S*[\p{L}\p{N}]\S*/u';

    /**
     * An article as the site shows it: its title, the moment it first appeared, its author (an editor id, none when
     * visitors do not see the name), its photo as an Image field renders it, its summary and the number of words of
     * its running text, from which the site works out the time it takes to read. Without a summary of its own the
     * article shows the opening of its text, in as many characters as a summary takes.
     *
     * The text follows the strips the request shows (PickStripVersion): the published version for a visitor, the
     * working copy in the edit mode.
     *
     * @throws NotAnArticle when the page is a page of the tree
     * @throws MediaDiskNotUsable when the article has a photo and the media disk gives no url a visitor can open
     */
    public function handle(Page $page): ArticleDescription
    {
        if ($page->collection === null) {
            throw NotAnArticle::for($page);
        }

        $strips = PickStripVersion::run($page);

        return new ArticleDescription(
            title: $page->title,
            datedAt: $page->dated_at,
            authorId: $page->author_shown ? $page->author_id : null,
            photo: $page->photo_id === null ? null : FindMedia::run([$page->photo_id])->image($page->photo_id)?->image(),
            summary: $page->summary ?? TakeOpeningSentences::run($strips, ArticleSummary::maxLength()),
            words: self::words($strips),
        );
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
