<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Data\UpdatedPage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\NewsLinks;
use Made\CmsPackage\Http\Cms\PageScreen;
use Made\CmsPackage\Http\Cms\PublicationChange;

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

    /** The card "Publiceren" on the screen of an article, where its forms and their refusals go back to. */
    public const string PUBLICATION = PageScreen::PUBLICATION;

    /** The flash that makes the card "Publiceren" of an article say once what it did: the article and the change. */
    private const string PUBLICATION_CHANGED = 'made-cms-package.article_publication';

    /** The notice of the news screen, under the filters, that says once what the star of a row did. */
    public const string NOTICE = 'made-cms-melding';

    /** The flash that makes the news screen say once that the star featured an article, or took it off. */
    private const string FEATURED = 'made-cms-package.article_featured';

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
     * Back to the card "Publiceren" on the screen of the article, which says once what it did.
     */
    public static function publication(Page $article, PublicationChange $change): RedirectResponse
    {
        return redirect()->to(NewsLinks::show($article))->withFragment(self::PUBLICATION)
            ->with(self::PUBLICATION_CHANGED, ['id' => $article->id, 'change' => $change->value]);
    }

    /**
     * What the card "Publiceren" of the article did right before; null when it did nothing.
     */
    public static function justChangedPublication(Request $request, Page $article): ?PublicationChange
    {
        $changed = $request->hasSession() ? $request->session()->get(self::PUBLICATION_CHANGED) : null;

        if (! is_array($changed) || ($changed['id'] ?? null) !== $article->id || ! is_string($changed['change'] ?? null)) {
            return null;
        }

        return PublicationChange::tryFrom($changed['change']);
    }

    /**
     * Back to the list of the news screen as it was, at the notice that says what the star did and offers to undo it.
     * Undoing says nothing more and goes back to the row of the article. The switch on the screen of the article goes
     * back to its card Publiceren, which says it once.
     *
     * @param  string|null  $list  the address of the list the star stood in (NewsAddress::carried()), null for the switch
     */
    public static function featured(Page $article, bool $featured, ?string $list, bool $undo): RedirectResponse
    {
        if ($list === null) {
            return self::publication($article, $featured ? PublicationChange::Featured : PublicationChange::Unfeatured);
        }

        if ($undo) {
            return redirect()->to($list)->withFragment('made-cms-bericht-'.$article->id);
        }

        return redirect()->to($list)->withFragment(self::NOTICE)
            ->with(self::FEATURED, ['id' => $article->id, 'featured' => $featured]);
    }

    /**
     * What the star of a row did right before: the article and whether it is featured now; null when it did nothing.
     *
     * @return array{id: int, featured: bool}|null
     */
    public static function justFeatured(Request $request): ?array
    {
        $featured = $request->hasSession() ? $request->session()->get(self::FEATURED) : null;

        if (! is_array($featured) || ! is_int($featured['id'] ?? null) || ! is_bool($featured['featured'] ?? null)) {
            return null;
        }

        return ['id' => $featured['id'], 'featured' => $featured['featured']];
    }

    /**
     * To the news screen, which says how to make the page that lists the articles while there is none.
     */
    public static function news(): RedirectResponse
    {
        return redirect()->to(NewsLinks::index());
    }
}
