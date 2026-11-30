<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Models\Redirect;

/**
 * A redirect went, with the address it had: an editor took it away, or a page took its address.
 */
final class RedirectDeleted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly Redirect $redirect,
        public readonly PagePath $path,
    ) {}
}
