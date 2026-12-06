<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Content;

use Illuminate\Http\RedirectResponse;
use Made\CmsPackage\Content\Actions\DeleteTag;
use Made\CmsPackage\Content\Models\Tag;
use Made\CmsPackage\Http\Requests\Content\DeleteTagRequest;
use Made\CmsPackage\Http\Responses\TagsRedirect;

/**
 * Takes a tag off every page and away, after the editor confirmed it on its card.
 */
final class DeleteTagController
{
    public function __invoke(DeleteTagRequest $request, Tag $tag): RedirectResponse
    {
        return TagsRedirect::deleted(DeleteTag::run($tag->id));
    }
}
