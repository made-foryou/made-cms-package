<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * Has no input: taking a tag off every page and away asks nothing more than the confirmation on its card.
 */
final class DeleteTagRequest extends LauncherRequest
{
    protected function error(string $key): string
    {
        return (string) __('made-cms-package::pages.errors.'.$key);
    }
}
