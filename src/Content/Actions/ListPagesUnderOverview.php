<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\Models\Page;

final class ListPagesUnderOverview
{
    use AsAction;

    public function __construct(private readonly Collections $collections) {}

    /**
     * The ids of the pages of the tree right under the overview page of a collection, in the order of the tree: the
     * pages made-cms:convert-to-article --all makes articles. The articles hang there too, but are not of the tree.
     *
     * @return list<int>
     *
     * @throws UnknownCollection
     * @throws OverviewPageMissing when no page lists the articles of the collection
     */
    public function handle(string $collection): array
    {
        $found = $this->collections->find($collection);
        $overview = FindOverviewPage::run($found) ?? throw OverviewPageMissing::for($found->key());

        return Page::query()->inTree()->childrenOf($overview)->inMenuOrder()->ids();
    }
}
