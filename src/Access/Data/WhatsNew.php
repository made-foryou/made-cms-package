<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Support\ReleaseNote;

/**
 * What an editor reads in Wat is er nieuw: the version that runs (FindRunningVersion) and since when this site runs it,
 * the notes of every version up to it, the newest first, the versions the editor did not see yet, and the one of those
 * that is announced. Without notes there is no version and nothing to tell.
 */
final readonly class WhatsNew
{
    /**
     * @param  list<ReleaseNote>  $versions
     * @param  list<string>  $unseen  the versions after the one the editor saw, up to the one that runs, oldest first
     * @param  ReleaseNote|null  $news  the newest version the editor did not see with something new or improved, the
     *                                  one Start and the edit bar announce; null when there is nothing to announce
     */
    public function __construct(
        public ?string $version,
        public ?CarbonImmutable $since,
        public array $versions,
        public array $unseen,
        public ?ReleaseNote $news,
    ) {}
}
