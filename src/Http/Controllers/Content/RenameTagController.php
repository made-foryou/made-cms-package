<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\RenameTag;
use Made\CmsPackage\Content\Exceptions\InvalidTagName;
use Made\CmsPackage\Content\Exceptions\TagNameTaken;
use Made\CmsPackage\Content\Exceptions\TagNameTooLong;
use Made\CmsPackage\Content\Exceptions\TagNotFound;
use Made\CmsPackage\Content\Models\Tag;
use Made\CmsPackage\Http\Requests\Content\RenameTagRequest;
use Made\CmsPackage\Http\Responses\TagsRedirect;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives a tag another name; a name another tag has first asks whether the two go together.
 */
final class RenameTagController
{
    public function __invoke(RenameTagRequest $request, Tag $tag): RedirectResponse
    {
        try {
            $renamed = RenameTag::run($tag->id, $request->name(), $request->mergeConfirmed());
        } catch (TagNotFound) {
            abort(Response::HTTP_NOT_FOUND);
        } catch (TagNameTaken $taken) {
            return TagsRedirect::askMerge($tag->id, $request->name(), $taken->tagId);
        } catch (InvalidTagName) {
            $request->reject('name', 'tag_required');
        } catch (TagNameTooLong) {
            $request->reject('name', 'tag_long');
        }

        return TagsRedirect::renamed($renamed);
    }
}
