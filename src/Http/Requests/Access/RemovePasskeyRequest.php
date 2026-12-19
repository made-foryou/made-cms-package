<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\PasskeyRemoval;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * An editor removes a passkey of their own in its window of Je account, after confirming it is them.
 */
final class RemovePasskeyRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toData(): PasskeyRemoval
    {
        return new PasskeyRemoval(
            editor: Visitor::requireEditor($this),
            passkeyId: (int) $this->route('passkey'),
            userAgent: $this->userAgent(),
        );
    }
}
