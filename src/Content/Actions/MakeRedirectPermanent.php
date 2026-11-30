<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Events\RedirectUpdated;
use Made\CmsPackage\Content\Models\Redirect;

final class MakeRedirectPermanent
{
    use AsAction;

    /**
     * "Maak permanent" (design 17.7): a redirect that sends its visitors on for good, without an end, also once its
     * last day passed.
     */
    public function handle(Redirect $redirect): Redirect
    {
        $changed = DB::transaction(function () use ($redirect): bool {
            $locked = Redirect::query()->whereKey($redirect->id)->lockForUpdate()->firstOrFail();

            if ($locked->type === RedirectType::Permanent && $locked->ends_on === null) {
                return false;
            }

            $locked->fill(['type' => RedirectType::Permanent, 'ends_on' => null])->save();

            return true;
        });

        $redirect->refresh();

        if ($changed) {
            RedirectUpdated::dispatch($redirect);
        }

        return $redirect;
    }
}
