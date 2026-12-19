<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\PasskeyRegistrationStart;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The script of the window Passkey toevoegen asks the options for the browser, once the editor confirmed it is them.
 */
final class PasskeyRegistrationOptionsRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(): PasskeyRegistrationStart
    {
        return new PasskeyRegistrationStart(Visitor::requireEditor($this));
    }
}
