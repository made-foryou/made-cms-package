<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Forms;

use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * "Opnieuw sturen" of a form: a button without fields.
 */
final class ResendFormMailRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
