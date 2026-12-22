<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Forms;

use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The address of the screen Formulieren: nothing in it changes what the screen shows, and it never refuses one.
 */
final class ShowFormsRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
