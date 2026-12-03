<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * This site runs a version it never ran: dispatched once per version, by the request or the run of the scheduler that
 * noted it first (NoteSiteVersion), whatever the number of servers.
 */
final class SiteVersionNoted
{
    use Dispatchable;

    public function __construct(
        public readonly string $version,
    ) {}
}
