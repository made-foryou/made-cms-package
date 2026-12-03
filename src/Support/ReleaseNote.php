<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

use Carbon\CarbonImmutable;

/**
 * What MADE tells editors about one version (lang/releases.php): the day it came out, a title in plain words and one
 * paragraph, the announcement on Start and the half sentence in the edit bar (null for a version with nothing to
 * announce), and what is new, improved and fixed.
 */
final readonly class ReleaseNote
{
    /**
     * @param  list<ReleaseNoteItem>  $new
     * @param  list<string>  $improved
     * @param  list<string>  $fixed
     */
    public function __construct(
        public string $version,
        public CarbonImmutable $date,
        public string $title,
        public string $lead,
        public ?string $announcement,
        public ?string $bar,
        public array $new,
        public array $improved,
        public array $fixed,
    ) {}

    /**
     * What announces this version on Start and in the mail after an update: its announcement, or its lead when a
     * host's copy has none.
     */
    public function announcementOrLead(): string
    {
        return $this->announcement ?? $this->lead;
    }
}
