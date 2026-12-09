<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Content\Models\Page;

/**
 * A live page went off the site: visitors no longer get it, while it keeps its address, its content and its versions,
 * so publishing it again brings it back. Only an article can be taken off the site now (TakeArticleOffline).
 */
final class PageTakenOffline implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly Page $page,
    ) {}
}
