<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * An editor read or closed Wat is er nieuw. It carries nothing: the version that runs is what they saw.
 */
final class MarkWhatsNewSeenRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function editor(): Editor
    {
        return Visitor::requireEditor($this);
    }
}
