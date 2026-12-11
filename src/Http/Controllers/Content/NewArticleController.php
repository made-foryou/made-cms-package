<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Actions\FindArticle;
use Made\CmsPackage\Content\Actions\FindDefaultShareImage;
use Made\CmsPackage\Content\Actions\FindMediaFolder;
use Made\CmsPackage\Content\Actions\FindOverviewPage;
use Made\CmsPackage\Content\Actions\ListCategories;
use Made\CmsPackage\Content\Actions\ListEditableStrips;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Content\NewArticleRequest;
use Made\CmsPackage\Http\Responses\ArticleCreatedResponse;
use Made\CmsPackage\Http\Responses\ArticleRedirect;
use Made\CmsPackage\Http\Responses\NewArticleResponse;
use Made\CmsPackage\Http\Responses\UpcomingScreenResponse;

/**
 * Nieuw bericht: the steps, or Klaar once right after they created the article. Without a collection the screen is
 * coming, as Nieuws; without the page that lists the articles, Nieuws says how to make it.
 */
final class NewArticleController
{
    public function __invoke(NewArticleRequest $request, Collections $collections): Response|RedirectResponse
    {
        $editor = Visitor::requireEditor($request);
        $screens = ListScreens::run($editor);
        $collection = $collections->first();

        if ($collection === null) {
            return UpcomingScreenResponse::make($editor, $screens, Screen::News);
        }

        $overview = FindOverviewPage::run($collection);

        if ($overview === null) {
            return ArticleRedirect::news();
        }

        $created = ArticleRedirect::justCreated($request);
        $article = $created === null ? null : FindArticle::run($collection, $created);
        $categories = ListCategories::run($collection->key());

        if ($article !== null) {
            return ArticleCreatedResponse::make($editor, $screens, $article, ListEditableStrips::run($article), $categories);
        }

        return NewArticleResponse::make($editor, $screens, $overview, $request->chosenPhoto(), FindMediaFolder::run($request->folderId()), $categories, FindDefaultShareImage::run());
    }
}
