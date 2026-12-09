<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * Has no input; it turns a refusal of the action into an error on the screen.
 */
final class RestorePageRequest extends LauncherRequest
{
    protected function error(string $key): string
    {
        return $this->pageError($key);
    }
}
