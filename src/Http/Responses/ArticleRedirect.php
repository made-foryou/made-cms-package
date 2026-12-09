<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Data\UpdatedPage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\NewsLinks;

final class ArticleRedirect
{
    /** The flash that makes the steps of a new article show Klaar once, right after they created it. */
    private const string CREATED = 'made-cms-package.article_created';

    /** The card "In de lijst" on the screen of an article, where saving it and a refusal go back to. */
    public const string LISTING = 'made-cms-lijst';

    /** The flash that makes the card "In de lijst" of an article say once that it is saved. */
    private const string LISTING_SAVED = 'made-cms-package.article_listing_saved';

    /** The flash that makes the card "De basis" of an article say once that it is saved. */
    private const string BASICS_SAVED = 'made-cms-package.article_basics_saved';

    public static function created(Page $article): RedirectResponse
    {
        return redirect()->to(NewsLinks::create())->with(self::CREATED, $article->id);
    }

    /**
     * The id of the article the steps created right before; null when they did not.
     */
    public static function justCreated(Request $request): ?int
    {
        $id = $request->hasSession() ? $request->session()->get(self::CREATED) : null;

        return is_int($id) ? $id : null;
    }

    /**
     * Back to the card "De basis" on the screen of the article, which says it is saved, or, when a live article got
     * another address, where the address it left sends its visitors now (PageRedirect::justMoved()).
     */
    public static function basicsSaved(UpdatedPage $updated): RedirectResponse
    {
        $article = $updated->page;
        $redirect = redirect()->to(NewsLinks::show($article))->withFragment(PageRedirect::BASICS);

        return PageRedirect::withMove($redirect, $updated) ?? $redirect->with(self::BASICS_SAVED, $article->id);
    }

    public static function justSavedBasics(Request $request, Page $article): bool
    {
        return $request->hasSession() && $request->session()->get(self::BASICS_SAVED) === $article->id;
    }

    /**
     * Back to the card "In de lijst" on the screen of the article, which says it is saved.
     */
    public static function listingSaved(Page $article): RedirectResponse
    {
        return redirect()->to(NewsLinks::show($article))->withFragment(self::LISTING)->with(self::LISTING_SAVED, $article->id);
    }

    public static function justSavedListing(Request $request, Page $article): bool
    {
        return $request->hasSession() && $request->session()->get(self::LISTING_SAVED) === $article->id;
    }

    /**
     * To the news screen, which says how to make the page that lists the articles while there is none.
     */
    public static function news(): RedirectResponse
    {
        return redirect()->to(NewsLinks::index());
    }
}
