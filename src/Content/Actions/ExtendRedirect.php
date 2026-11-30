<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Events\RedirectUpdated;
use Made\CmsPackage\Content\Models\Redirect;

final class ExtendRedirect
{
    use AsAction;

    /**
     * "Verleng met een maand" (design 17.7): a temporary redirect works a month longer, from its last day, or from
     * today once that passed; on the same day of the month, or the last day of a shorter month. A redirect without an
     * end stays as it is.
     */
    public function handle(Redirect $redirect): Redirect
    {
        $extended = DB::transaction(function () use ($redirect): bool {
            $locked = Redirect::query()->whereKey($redirect->id)->lockForUpdate()->firstOrFail();

            if ($locked->type !== RedirectType::Temporary || $locked->ends_on === null) {
                return false;
            }

            $today = now()->toImmutable()->startOfDay();
            $locked->fill(['ends_on' => $locked->ends_on->max($today)->addMonthNoOverflow()->toDateString()])->save();

            return true;
        });

        $redirect->refresh();

        if ($extended) {
            RedirectUpdated::dispatch($redirect);
        }

        return $redirect;
    }
}
