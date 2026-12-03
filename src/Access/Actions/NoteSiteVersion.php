<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Events\SiteVersionNoted;
use Made\CmsPackage\Access\Models\SiteVersion;

final class NoteSiteVersion
{
    use AsAction;

    /**
     * The moment this site first ran a version, noted the first time it is asked: "bijgewerkt op". A version that is
     * noted costs one read. Two requests at once note it once (the unique version, insertOrIgnore, then a read), and
     * PostgreSQL never aborts a transaction around it. Only the insert that made the row says so (SiteVersionNoted),
     * so a version is told once, also by two servers at once.
     */
    public function handle(string $version): CarbonImmutable
    {
        $noted = SiteVersion::query()->version($version)->first();

        if ($noted === null) {
            $inserted = SiteVersion::query()->insertOrIgnore(['version' => $version, 'first_ran_at' => now()]);
            $noted = SiteVersion::query()->version($version)->firstOrFail();

            if ($inserted === 1) {
                SiteVersionNoted::dispatch($version);
            }
        }

        return $noted->first_ran_at;
    }
}
