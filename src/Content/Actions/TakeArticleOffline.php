<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Events\PageTakenOffline;
use Made\CmsPackage\Content\Exceptions\ArticleNotLive;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Page;

final class TakeArticleOffline
{
    use AsAction;

    /**
     * Takes a live article off the site: it is a draft again, which visitors do not get, while its address stays taken
     * and it keeps what went live (strips), its draft, its versions and its fields, the date included, so publishing
     * it again brings it back as it was (ArticleState::takenOff()). A plan and the note of a plan that failed go with
     * it. It runs through ChangeDraft, which decides from the stored row and leaves an article in the bin alone.
     *
     * @throws NotAnArticle for a page of the tree
     * @throws ArticleNotLive for an article that is not on the site
     */
    public function handle(Page $article, ?int $editorId = null): Page
    {
        ChangeDraft::run($article, static function (PageStrips $strips, Page $article): void {
            if ($article->collection === null) {
                throw NotAnArticle::for($article);
            }

            if ($article->status !== PageStatus::Published) {
                throw ArticleNotLive::for($article);
            }

            $article->status = PageStatus::Draft;
            $article->publish_at = null;
            $article->scheduled_by = null;
            $article->publish_failed_at = null;

            PageTakenOffline::dispatch($article);
        }, $editorId);

        return $article;
    }
}
