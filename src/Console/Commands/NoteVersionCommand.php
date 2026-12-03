<?php

declare(strict_types=1);

namespace Made\CmsPackage\Console\Commands;

use Illuminate\Console\Command;
use Made\CmsPackage\Access\Actions\FindRunningVersion;
use Made\CmsPackage\Access\Actions\NoteSiteVersion;

/**
 * Notes the version this site runs, so a deploy is noticed also when nobody opens the CMS: the first time, the owners
 * hear about it by mail. The package runs it every five minutes.
 */
final class NoteVersionCommand extends Command
{
    protected $signature = 'made-cms:note-version';

    protected $description = 'Note the version of Made CMS this site runs, and mail the owners about a new one';

    public function handle(): int
    {
        $version = FindRunningVersion::run();

        if ($version === null) {
            $this->components->info((string) __('made-cms-package::console.version.none'));

            return self::SUCCESS;
        }

        $since = NoteSiteVersion::run($version);

        $this->components->info((string) __('made-cms-package::console.version.running', [
            'version' => $version,
            'moment' => $since->format('Y-m-d H:i'),
        ]));

        return self::SUCCESS;
    }
}
