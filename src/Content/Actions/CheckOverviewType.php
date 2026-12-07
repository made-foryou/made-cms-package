<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Exceptions\OverviewPageTaken;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\PageTypes\PageType;
use Made\CmsPackage\Content\PageTypes\PageTypes;

final class CheckOverviewType
{
    use AsAction;

    public function __construct(
        private readonly PageTypes $types,
    ) {}

    /**
     * Refuses a type of the catalogue that ListOfferedPageTypes holds back from the page: the overview type of a
     * collection whose articles another page lists. No type, and a type the site no longer defines, pass.
     *
     * @param  Page|null  $page  the page that gets the type; null for a new page
     *
     * @throws OverviewPageTaken
     */
    public function handle(?string $type, ?Page $page = null): void
    {
        if ($type === null || ! $this->types->has($type)) {
            return;
        }

        $offered = array_map(static fn (PageType $offered): string => $offered->key(), ListOfferedPageTypes::run($page));

        if (! in_array($type, $offered, true)) {
            throw OverviewPageTaken::type($type);
        }
    }
}
