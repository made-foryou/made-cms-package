<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\DescribeWhatsNew;
use Made\CmsPackage\Access\Actions\ListScreens;
use Made\CmsPackage\Access\Actions\MarkWhatsNewSeen;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Responses\WhatsNewResponse;

/**
 * The page of Wat is er nieuw, open for every editor. Opening it is reading it: the version that runs counts as seen
 * before the page is read, so the menu no longer says there is news.
 */
final class WhatsNewController
{
    public function __invoke(Request $request): Response
    {
        $editor = Visitor::requireEditor($request);

        MarkWhatsNewSeen::run($editor);

        return WhatsNewResponse::page($editor, ListScreens::run($editor), DescribeWhatsNew::run($editor));
    }
}
