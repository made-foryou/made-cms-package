<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Forms;

use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The address of the steps of a new form: nothing in it changes what they show, and it never refuses one.
 */
final class NewFormRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
