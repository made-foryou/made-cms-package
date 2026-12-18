<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Access;

use Made\CmsPackage\Access\Data\EmailChangeUndo;
use Made\CmsPackage\Access\Data\EmailUndoLink;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The link to undo a change of an address, opened or with its button pressed, by whoever has the old mailbox: no
 * editor needs to be logged in.
 */
final class UndoEmailChangeRequest extends LauncherRequest
{
    public function token(): string
    {
        $token = $this->route('token');

        return is_string($token) ? $token : '';
    }

    public function toLink(): EmailUndoLink
    {
        return new EmailUndoLink($this->token());
    }

    public function toData(): EmailChangeUndo
    {
        return new EmailChangeUndo($this->token(), $this->userAgent());
    }
}
