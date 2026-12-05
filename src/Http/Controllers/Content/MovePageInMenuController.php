<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Made\CmsPackage\Content\Actions\MovePageInMenu;
use Made\CmsPackage\Content\Exceptions\InvalidMenuPosition;
use Made\CmsPackage\Content\Exceptions\PageNotInMenu;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Requests\Content\MovePageInMenuRequest;
use Made\CmsPackage\Http\Responses\PageTreeResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Moves a page to another place in a menu the site names next to the main menu. The list reads the screen again
 * afterwards, so there is nothing to answer.
 */
final class MovePageInMenuController
{
    public function __invoke(MovePageInMenuRequest $request, Page $page, string $menu): Response
    {
        try {
            MovePageInMenu::run($page, $menu, $request->position());
        } catch (UnknownMenu) {
            abort(Response::HTTP_NOT_FOUND);
        } catch (InvalidMenuPosition) {
            $request->reject('position', 'menu_position_invalid');
        } catch (PageNotInMenu) {
            $request->reject('position', 'menu_page_out');
        }

        return PageTreeResponse::moved();
    }
}
