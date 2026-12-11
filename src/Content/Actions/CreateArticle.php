<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\ArticleListing;
use Made\CmsPackage\Content\Data\NewArticle;
use Made\CmsPackage\Content\Data\NewPage;
use Made\CmsPackage\Content\Exceptions\ArticlePhotoRefused;
use Made\CmsPackage\Content\Exceptions\ArticleSummaryTooLong;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Exceptions\InvalidPageSlug;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\PageSlugTooLong;
use Made\CmsPackage\Content\Exceptions\ParentPageDeleted;
use Made\CmsPackage\Content\Exceptions\ParentPageNotFound;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\Models\Page;

final class CreateArticle
{
    use AsAction;

    public function __construct(private readonly Collections $collections) {}

    /**
     * Creates an article as a draft under the page that lists the articles of its collection, at the address of that
     * page plus its slug, written by the editor who creates it, with the strips its collection starts with, and its
     * category, photo and summary when the editor gave them. It is the one way an article comes to be.
     *
     * Everything happens in one transaction, all or nothing. CreatePage makes the page and its address, as for any
     * page; the page then becomes an article and is saved at once, because ChangeDraft and UpdateArticleListing read
     * the row again and UpdateArticleListing refuses a page that is no article; CheckArticleCategory reads the category
     * after the article, as every change of a category locks. The draft comes from StartDraft and the
     * photo and the summary from UpdateArticleListing, so their rules are never a second copy. PageCreated waits for
     * the commit and then holds the article.
     *
     * @throws UnknownCollection
     * @throws OverviewPageMissing when no page lists the articles of the collection, also when it goes meanwhile
     * @throws InvalidPageSlug
     * @throws PageSlugTooLong
     * @throws PagePathTooLong
     * @throws PagePathTaken
     * @throws ArticleSummaryTooLong
     * @throws ArticlePhotoRefused when the file is gone, is no image or is an svg
     * @throws CategoryNotFound when the category is gone or of another collection
     */
    public function handle(NewArticle $new): Page
    {
        $collection = $this->collections->find($new->collection);
        $overview = FindOverviewPage::run($collection) ?? throw OverviewPageMissing::for($collection->key());

        try {
            return DB::transaction(static function () use ($new, $collection, $overview): Page {
                $article = CreatePage::run(new NewPage(
                    title: $new->title,
                    slug: $new->slug,
                    parentId: $overview->id,
                    inMenu: false,
                    editorId: $new->editorId,
                ));

                CheckArticleCategory::run($collection->key(), $new->categoryId);

                $article->collection = $collection->key();
                $article->author_id = $new->editorId;
                $article->category_id = $new->categoryId;
                $article->save();

                StartDraft::run($article, $collection, $new->editorId);
                UpdateArticleListing::run($article, new ArticleListing($new->photoId, $new->summary, $new->editorId));

                return $article;
            });
        } catch (ParentPageNotFound|ParentPageDeleted) {
            throw OverviewPageMissing::for($collection->key());
        }
    }
}
