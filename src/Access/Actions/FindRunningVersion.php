<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Support\InstalledPackage;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\ReleaseNotes;

final class FindRunningVersion
{
    use AsAction;

    public function __construct(
        private readonly InstalledPackage $package,
        private readonly ReleaseNotes $notes,
    ) {}

    /**
     * The version with notes for editors that counts as running: the newest that does not come after the version
     * Composer installed (a release without notes counts as the one before it), and for a branch such as dev-main or
     * a version it cannot read, the newest. The one rule for the versions a site ran, the version an editor saw and
     * what is new; null without notes or for a version older than every note.
     */
    public function handle(): ?string
    {
        $installed = $this->package->number();

        foreach ($this->notes->for(Locale::launcher()) as $note) {
            if ($installed === null || version_compare($note->version, $installed, '<=')) {
                return $note->version;
            }
        }

        return null;
    }
}
