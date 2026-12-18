<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\EmailChangeLookup;
use Made\CmsPackage\Access\Models\EmailChange;

/**
 * The new address a browser of the editor waits for a code of, or null when its code no longer works: only the newest
 * request of that browser counts, as at ConfirmEmailChange.
 */
final class FindPendingEmailChange
{
    use AsAction;

    public function handle(EmailChangeLookup $lookup): ?string
    {
        return EmailChange::query()
            ->ofEditor($lookup->editorId)
            ->pending()
            ->boundTo($lookup->binding)
            ->latestFirst()
            ->first()
            ?->email;
    }
}
