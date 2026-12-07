<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\PageTypes\PageType;
use Made\CmsPackage\Content\PageTypes\PageTypes;

final class ListOfferedPageTypes
{
    use AsAction;

    public function __construct(
        private readonly PageTypes $types,
        private readonly Collections $collections,
    ) {}

    /**
     * The page types a page can get, in the order of the catalogue: every type but the overview type of a collection
     * whose articles another page lists already (FindOverviewPage). The page that lists them keeps its own type.
     *
     * @param  Page|null  $page  the page that gets a type; null for a new page
     * @return list<PageType>
     */
    public function handle(?Page $page = null): array
    {
        $taken = [];

        foreach ($this->collections->all() as $collection) {
            $overview = FindOverviewPage::run($collection);

            if ($overview !== null && $overview->id !== $page?->id) {
                $taken[] = $collection->overviewType();
            }
        }

        return array_values(array_filter(
            $this->types->all(),
            static fn (PageType $type): bool => ! in_array($type->key(), $taken, true),
        ));
    }
}
