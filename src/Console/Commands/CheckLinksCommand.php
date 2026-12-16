<?php

declare(strict_types=1);

namespace Made\CmsPackage\Console\Commands;

use Illuminate\Console\Command;
use Made\CmsPackage\Content\Actions\CheckLinks;
use Made\CmsPackage\Content\Actions\StartLinkCheck;

/**
 * Checks whether the addresses the site links to still work: every night in the host's scheduler (`links.check`),
 * or by hand. It leaves the round to one an editor started on the screen Links.
 */
final class CheckLinksCommand extends Command
{
    protected $signature = 'made-cms:links:check';

    protected $description = 'Check whether every address the Made CMS links to still works';

    public function handle(): int
    {
        if (! StartLinkCheck::claim()) {
            $this->components->info((string) __('made-cms-package::console.links_check.running'));

            return self::SUCCESS;
        }

        try {
            $checked = CheckLinks::run();
        } finally {
            StartLinkCheck::release();
        }

        if ($checked->addresses === 0) {
            $this->components->info((string) __('made-cms-package::console.links_check.nothing'));

            return self::SUCCESS;
        }

        $this->components->info((string) __('made-cms-package::console.links_check.checked', [
            'addresses' => trans_choice('made-cms-package::console.links_check.addresses', $checked->addresses),
            'works' => $checked->works,
            'broken' => $checked->broken,
            'cannot_check' => $checked->cannotCheck,
            'failing' => $checked->failing,
        ]));

        return self::SUCCESS;
    }
}
