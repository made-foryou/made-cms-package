<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ListScreenEditors;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Access\Actions\NameEditors;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Actions\DescribePageMeta;
use Made\CmsPackage\Content\Actions\DescribePageRemoval;
use Made\CmsPackage\Content\Actions\DescribeShareImage;
use Made\CmsPackage\Content\Actions\FindArticle;
use Made\CmsPackage\Content\Actions\FindFormerAddress;
use Made\CmsPackage\Content\Actions\FindGooglebotVisit;
use Made\CmsPackage\Content\Actions\FindMediaFolder;
use Made\CmsPackage\Content\Actions\FindOverviewPage;
use Made\CmsPackage\Content\Actions\ListCategories;
use Made\CmsPackage\Content\Actions\ListEditableStrips;
use Made\CmsPackage\Content\Actions\ListPageAttention;
use Made\CmsPackage\Content\Actions\ListPageMedia;
use Made\CmsPackage\Content\Actions\ListPages;
use Made\CmsPackage\Content\Actions\ListPageVersions;
use Made\CmsPackage\Content\Actions\MakeFallbackDescription;
use Made\CmsPackage\Content\Actions\MakeFallbackTitle;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Content\ShowArticleRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;
use Made\CmsPackage\Http\Responses\PageRedirect;
use Made\CmsPackage\Http\Responses\ShowArticleResponse;
use Made\CmsPackage\Http\Session\MediaFolderMemory;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * One article (Nieuws 3.1–3.3): what it asks for attention, when visitors see it, its basics, how it shows in the list,
 * what is in it, how Google and a shared link show it, its versions, deleting it, and the article in short beside the
 * cards. An article of a collection the site no longer has is not there.
 */
final class ShowArticleController
{
    public function __invoke(ShowArticleRequest $request, Page $page, Collections $collections): Response
    {
        $editor = Visitor::requireEditor($request);
        $collection = $collections->first();
        $article = $collection === null ? null : FindArticle::run($collection, $page->id);

        abort_if($collection === null || $article === null, HttpResponse::HTTP_NOT_FOUND);

        $history = ListPageVersions::run($article);
        // The visitors of a deleted article may go to a page or another article; the menu gets the tree alone.
        $pages = ListPages::run(articles: true);
        $removal = DescribePageRemoval::run($article, $pages);

        return ShowArticleResponse::make(
            editor: $editor,
            screens: ListScreens::run($editor),
            article: $article,
            overview: FindOverviewPage::run($collection),
            attention: ListPageAttention::run($article),
            writers: ListScreenEditors::run(Screen::News, $article->author_id),
            pages: $pages->withoutArticles(),
            removal: $removal,
            removalStep: $request->removalStep(),
            removalChoice: $request->removalChoice(),
            formerAddress: FindFormerAddress::run($article),
            moved: PageRedirect::justMoved($request, $article),
            basicsSaved: ArticleRedirect::justSavedBasics($request, $article),
            photoId: $request->chosenPhoto($article->photo_id),
            listingSaved: ArticleRedirect::justSavedListing($request, $article),
            strips: ListEditableStrips::run($article),
            media: ListPageMedia::run($article),
            meta: DescribePageMeta::run($article),
            googleSeen: FindGooglebotVisit::run($article),
            fallbackTitle: MakeFallbackTitle::run($article),
            fallbackDescription: MakeFallbackDescription::run($article),
            metaSaved: PageRedirect::justSavedMeta($request, $article),
            share: DescribeShareImage::run($article),
            folder: FindMediaFolder::run(MediaFolderMemory::of($request)->id()),
            shareSaved: PageRedirect::justSavedShare($request, $article),
            history: $history,
            restored: PageRedirect::justRestoredVersion($request, $article),
            names: NameEditors::run(array_values(array_filter([$article->author_id, $article->scheduled_by, ...$history->editors()], is_int(...)))),
            publication: ArticleRedirect::justChangedPublication($request, $article),
            categories: ListCategories::run($collection->key()),
        );
    }
}
