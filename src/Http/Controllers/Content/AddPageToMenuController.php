<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\PutPageInMenu;
use Made\CmsPackage\Content\Exceptions\PageNotFound;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Http\Requests\Content\AddPageToMenuRequest;
use Made\CmsPackage\Http\Responses\PageRedirect;
use Symfony\Component\HttpFoundation\Response;

/**
 * Puts a page last in a menu the site names next to the main menu, from "Pagina toevoegen" in the block of that menu.
 */
final class AddPageToMenuController
{
    public function __invoke(AddPageToMenuRequest $request, string $menu): RedirectResponse
    {
        try {
            $page = PutPageInMenu::run($request->pageId(), $menu);
        } catch (UnknownMenu) {
            abort(Response::HTTP_NOT_FOUND);
        } catch (PageNotFound) {
            $request->reject('page_id', 'menu_page_missing');
        }

        return PageRedirect::putInMenu($page, $menu);
    }
}
