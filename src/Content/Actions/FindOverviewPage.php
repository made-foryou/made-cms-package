<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Models\Page;

final class FindOverviewPage
{
    use AsAction;

    /**
     * The page that lists the articles of a collection: the page of the tree with its overview type, null while no
     * page has it. One page has that type; should two requests have given it at the same moment, the oldest page
     * lists them.
     */
    public function handle(Collection $collection): ?Page
    {
        return Page::query()->inTree()->ofType($collection->overviewType())->with('route')->orderBy('id')->first();
    }
}
