<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\TakePageOutOfMenu;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Responses\PageRedirect;
use Symfony\Component\HttpFoundation\Response;

/**
 * Takes a page out of a menu the site names next to the main menu, from "Uit het menu" in the block of that menu.
 */
final class RemovePageFromMenuController
{
    public function __invoke(Page $page, string $menu): RedirectResponse
    {
        try {
            TakePageOutOfMenu::run($page, $menu);
        } catch (UnknownMenu) {
            abort(Response::HTTP_NOT_FOUND);
        }

        return PageRedirect::takenOutOfMenu($page, $menu);
    }
}
