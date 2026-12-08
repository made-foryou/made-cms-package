<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\PageTypes\Valid\Nested;

use Made\CmsPackage\Content\Collections\Collection;

/**
 * A collection in the folder of the page types: the page types pass it over, because it is no kind of page.
 */
final class Blog extends Collection
{
    public function key(): string
    {
        return 'blog';
    }

    public function overviewType(): string
    {
        return 'landing';
    }
}
