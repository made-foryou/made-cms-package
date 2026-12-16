<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\JsonResponse;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Actions\DescribeLinkTarget;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\Content\LinkTargetRequest;
use Made\CmsPackage\Http\Responses\LinkTargetResponse;

/**
 * What the picker of a link in the edit shell of a page shows of a destination, without the page itself among the
 * places it stands on.
 */
final class DescribeLinkTargetController
{
    public function __invoke(LinkTargetRequest $request, Page $page): JsonResponse
    {
        $target = $request->toData();

        if ($target === null) {
            return LinkTargetResponse::none();
        }

        return LinkTargetResponse::describe(DescribeLinkTarget::run($target, $page->id), $request->newTab(), $request->rel(), Visitor::opens($request, Screen::Links));
    }
}
