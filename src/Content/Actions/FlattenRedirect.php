<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Events\RedirectUpdated;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\Redirect;

final class FlattenRedirect
{
    use AsAction;

    /**
     * "Herstellen" of a chain (design 17.8): a redirect whose destination sends its visitors on itself points straight
     * at the end (TraceRedirect), so it follows that page when it moves. Only this redirect changes: the ones it
     * passed stay, links may still go there. A redirect that is no chain stays as it is; one that loops is refused.
     *
     * @throws RedirectRefused
     */
    public function handle(Redirect $redirect): Redirect
    {
        $flattened = DB::transaction(function () use ($redirect): bool {
            $locked = Redirect::query()->whereKey($redirect->id)->with(['link', 'route'])->lockForUpdate()->firstOrFail();

            if ($locked->link === null || $locked->route === null) {
                return false;
            }

            $from = PagePath::fromString($locked->route->path);
            $trace = TraceRedirect::run($locked->link, $from);

            if ($trace->loops) {
                throw RedirectRefused::looping($trace, $from);
            }

            if ($trace->hops === []) {
                return false;
            }

            $locked->link_id = $trace->end->id;
            $locked->save();

            return true;
        });

        $redirect->refresh();

        if ($flattened) {
            RedirectUpdated::dispatch($redirect);
        }

        return $redirect;
    }
}
