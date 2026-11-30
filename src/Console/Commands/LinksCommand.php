<?php

declare(strict_types=1);

namespace Made\CmsPackage\Console\Commands;

use Illuminate\Console\Command;
use Made\CmsPackage\Content\Actions\RebuildLinks;

/**
 * Makes the links of every page destinations and builds where every link is: once after the update that brought
 * destinations, and after content was written without the CMS (a seeder, an import).
 */
final class LinksCommand extends Command
{
    protected $signature = 'made-cms:links';

    protected $description = 'Make every link of the Made CMS a destination and build where every link is used again';

    public function handle(): int
    {
        $rebuilt = RebuildLinks::run();

        $this->components->info((string) __('made-cms-package::console.links.rebuilt', [
            'pages' => trans_choice('made-cms-package::console.links.pages', $rebuilt->pages),
            'converted' => trans_choice('made-cms-package::console.links.converted', $rebuilt->converted),
            'places' => trans_choice('made-cms-package::console.links.places', $rebuilt->places),
        ]));

        return self::SUCCESS;
    }
}
