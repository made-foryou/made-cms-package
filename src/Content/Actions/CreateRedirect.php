<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\NewRedirect;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Events\RedirectCreated;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\Redirect;

final class CreateRedirect
{
    use AsAction;

    /**
     * Makes a redirect: its address in cms_routes and where it sends its visitors (CheckRedirect), permanent or up to
     * and including the last day of a temporary one; a permanent redirect has no end. It works at once.
     *
     * @throws RedirectRefused
     */
    public function handle(NewRedirect $new): Redirect
    {
        $endsOn = $new->type === RedirectType::Temporary ? $new->endsOn : null;

        try {
            $redirect = DB::transaction(function () use ($new, $endsOn): Redirect {
                $link = CheckRedirect::run($new->from, $new->to, $new->type, $endsOn);

                $redirect = Redirect::query()->create([
                    'link_id' => $link->id,
                    'type' => $new->type,
                    'origin' => $new->origin,
                    'from_page_id' => $new->fromPageId,
                    'ends_on' => $endsOn?->toDateString(),
                    'created_by' => $new->editorId,
                ]);
                $redirect->route()->create(['path' => $new->from->value]);

                return $redirect->load(['route', 'link']);
            });
        } catch (UniqueConstraintViolationException) {
            // Another request gave the address to a page or a redirect after the check: the unique index of cms_routes
            // is the last guard. Caught outside the transaction, so it has been rolled back; the check says which it
            // was, else it was a page, the one other writer of an address.
            CheckRedirect::run($new->from, $new->to, $new->type, $endsOn);

            throw RedirectRefused::from('page', ['path' => $new->from->value]);
        }

        RedirectCreated::dispatch($redirect);

        return $redirect;
    }
}
