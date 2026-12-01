<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Events\RedirectUpdated;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\Redirect;

final class MakeRedirectPermanent
{
    use AsAction;

    /**
     * "Maak permanent" (design 17.7): a redirect that sends its visitors on for good, without an end, also once its
     * last day passed. TraceRedirect stops at a temporary redirect, so a permanent one may lead back to it; making it
     * permanent then makes a loop, which is refused.
     *
     * @throws RedirectRefused
     */
    public function handle(Redirect $redirect): Redirect
    {
        $changed = DB::transaction(function () use ($redirect): bool {
            $locked = Redirect::query()->whereKey($redirect->id)->with(['link', 'route'])->lockForUpdate()->firstOrFail();

            if ($locked->type === RedirectType::Permanent && $locked->ends_on === null) {
                return false;
            }

            if ($locked->link !== null && $locked->route !== null) {
                $from = PagePath::fromString($locked->route->path);
                $trace = TraceRedirect::run($locked->link, $from);

                if ($trace->loops) {
                    throw RedirectRefused::looping($trace, $from);
                }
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
