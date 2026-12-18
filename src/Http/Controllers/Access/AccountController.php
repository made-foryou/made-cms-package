<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Access\Actions\OpenAccount;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Responses\AccountRedirect;
use Made\CmsPackage\Http\Responses\AccountResponse;

/**
 * The page Je account, open for every editor: their name, their address, how they log in, their theme and their roles.
 */
final class AccountController
{
    public function __invoke(Request $request): Response
    {
        $editor = Visitor::requireEditor($request);

        return AccountResponse::page($editor, ListScreens::run($editor), OpenAccount::run($editor), AccountRedirect::justRenamed($request));
    }
}
