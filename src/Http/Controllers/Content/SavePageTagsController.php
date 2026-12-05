<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\SyncPageTags;
use Made\CmsPackage\Content\Exceptions\InvalidTagName;
use Made\CmsPackage\Content\Exceptions\PageNotFound;
use Made\CmsPackage\Content\Exceptions\TagNameTooLong;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Requests\Content\SavePageTagsRequest;
use Made\CmsPackage\Http\Responses\PageRedirect;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives a page the tags an editor chose in the window of its row on the pages screen.
 */
final class SavePageTagsController
{
    public function __invoke(SavePageTagsRequest $request, Page $page): RedirectResponse
    {
        try {
            $tagged = SyncPageTags::run($page, $request->toData());
        } catch (PageNotFound) {
            abort(Response::HTTP_NOT_FOUND);
        } catch (InvalidTagName) {
            $request->reject('new_tag', 'tag_required');
        } catch (TagNameTooLong) {
            $request->reject('new_tag', 'tag_long');
        }

        return PageRedirect::tagsSaved($tagged, $request->block(), $request->screenQuery());
    }
}
