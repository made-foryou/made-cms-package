<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\RedirectChanges;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Events\RedirectUpdated;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\Redirect;

final class UpdateRedirect
{
    use AsAction;

    /**
     * Saves a redirect as the editor changed it: its address, where it goes (CheckRedirect, which lets it keep its own
     * address and the last day it had) and for how long; a permanent redirect has no end. It reads the redirect again
     * with its row locked, so two changes at the same moment follow each other. It works at once.
     *
     * @throws RedirectRefused
     */
    public function handle(Redirect $redirect, RedirectChanges $changes): Redirect
    {
        $endsOn = $changes->type === RedirectType::Temporary ? $changes->endsOn : null;

        try {
            DB::transaction(function () use ($redirect, $changes, $endsOn): void {
                $locked = Redirect::query()->whereKey($redirect->id)->lockForUpdate()->firstOrFail();
                $link = CheckRedirect::run($changes->from, $changes->to, $changes->type, $endsOn, $locked);

                $locked->fill([
                    'link_id' => $link->id,
                    'type' => $changes->type,
                    'ends_on' => $endsOn?->toDateString(),
                ])->save();
                $locked->route()->update(['path' => $changes->from->value]);
            });
        } catch (UniqueConstraintViolationException) {
            // Another request gave the new address to a page or a redirect after the check: the unique index of
            // cms_routes is the last guard. Caught outside the transaction, so it has been rolled back.
            CheckRedirect::run($changes->from, $changes->to, $changes->type, $endsOn, $redirect);

            throw RedirectRefused::from('page', ['path' => $changes->from->value]);
        }

        $redirect->refresh()->load(['route', 'link']);
        RedirectUpdated::dispatch($redirect);

        return $redirect;
    }
}
