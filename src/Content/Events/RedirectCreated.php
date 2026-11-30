<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Content\Models\Redirect;

final class RedirectCreated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Redirect $redirect) {}
}
