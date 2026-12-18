<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Back to the card of Je account a form came from: the card Naam says once that it is saved.
 */
final class AccountRedirect
{
    public const string NAME = 'made-cms-naam';

    private const string RENAMED = 'made-cms-package.account.renamed';

    /**
     * The card Naam, where a refused name goes back to.
     */
    public static function url(): string
    {
        return route('made-cms-package.account').'#'.self::NAME;
    }

    public static function renamed(): RedirectResponse
    {
        return redirect()->to(self::url())->with(self::RENAMED, true);
    }

    public static function justRenamed(Request $request): bool
    {
        return $request->hasSession() && $request->session()->get(self::RENAMED) === true;
    }
}
