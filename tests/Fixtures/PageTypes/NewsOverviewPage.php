<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\PageTypes;

use Made\CmsPackage\Content\PageTypes\PageType;

/**
 * The page type of the page that lists the news of the fixture collection.
 */
final class NewsOverviewPage extends PageType
{
    public function key(): string
    {
        return 'nieuwsoverzicht';
    }

    public function label(): string
    {
        return 'Nieuwsoverzicht';
    }
}
