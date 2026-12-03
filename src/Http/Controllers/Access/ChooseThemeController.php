<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ChooseTheme;
use Made\CmsPackage\Http\Requests\Access\ChooseThemeRequest;
use Made\CmsPackage\Http\Responses\ThemeResponse;

/**
 * The theme of the account menu, wherever the menu is (the shell, the edit shell, the edit bar on the site).
 */
final class ChooseThemeController
{
    public function __invoke(ChooseThemeRequest $request): Response|RedirectResponse
    {
        $choice = $request->toData();

        ChooseTheme::run($choice);

        return ThemeResponse::chosen($request, $choice->theme);
    }
}
