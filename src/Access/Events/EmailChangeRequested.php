<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Made\CmsPackage\Access\Data\IssuedEmailChange;

/**
 * A code is on its way to a new address that nobody has. It carries the code, so it is handled synchronously.
 */
final class EmailChangeRequested
{
    use Dispatchable;

    public function __construct(
        public readonly IssuedEmailChange $issued,
    ) {}
}
