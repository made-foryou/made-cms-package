<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Models\Redirect;

final class RecordRedirectUse
{
    use AsAction;

    /**
     * Notes that a redirect sent someone on, at most once a day (in the timezone of the app), so the CMS can tell which
     * redirects nobody used for a year; never for an editor in the edit mode or the preview. It changes nothing else
     * of the redirect, also not when it was last changed. False when it noted nothing.
     */
    public function handle(int $redirectId, bool $editing = false): bool
    {
        if ($editing) {
            return false;
        }

        $now = now()->toImmutable();

        return Redirect::query()
            ->whereKey($redirectId)
            ->notUsedSince($now->startOfDay())
            ->toBase()
            ->update(['last_used_at' => $now]) > 0;
    }
}
