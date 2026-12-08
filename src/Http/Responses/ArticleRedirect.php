<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\NewsLinks;

final class ArticleRedirect
{
    /** The flash that makes the steps of a new article show Klaar once, right after they created it. */
    private const string CREATED = 'made-cms-package.article_created';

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
     * To the news screen, which says how to make the page that lists the articles while there is none.
     */
    public static function news(): RedirectResponse
    {
        return redirect()->to(NewsLinks::index());
    }
}
