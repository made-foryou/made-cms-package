<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Models\Redirect;

final class RemoveRedirectsAt
{
    use AsAction;

    /**
     * A page wins an address: takes away the redirects at the addresses a page is about to get, in the transaction of
     * the caller, which then writes those addresses. It reads them without a lock, because a locking read of an address
     * that is not there locks a gap on MySQL, in which two pages made at the same moment would deadlock; a redirect
     * stored at the same moment meets the unique index of cms_routes instead. The number it took away.
     *
     * @param  list<PagePath>  $paths
     */
    public function handle(array $paths): int
    {
        if ($paths === []) {
            return 0;
        }

        $redirects = Redirect::query()->atPaths($paths)->orderBy('id')->get();

        $redirects->each(DeleteRedirect::run(...));

        return $redirects->count();
    }
}
