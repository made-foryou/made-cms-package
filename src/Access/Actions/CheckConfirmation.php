<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\ConfirmationCheck;

/**
 * The one rule for how long a login or a confirmation counts as proof that the editor is at the keyboard: something
 * sensitive (a new password) asks to confirm again after auth.confirm_minutes.
 */
final class CheckConfirmation
{
    use AsAction;

    public function handle(ConfirmationCheck $check): bool
    {
        if ($check->verifiedAt === null) {
            return false;
        }

        return now()->getTimestamp() - $check->verifiedAt <= config()->integer('made-cms-package.auth.confirm_minutes') * 60;
    }
}
