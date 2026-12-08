<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Collections\Valid;

use Made\CmsPackage\Content\Collections\Collection;

/**
 * The news of the fixture site: articles under the page of the type "nieuwsoverzicht", with a hero only.
 */
final class News extends Collection
{
    public function key(): string
    {
        return 'nieuws';
    }

    public function label(): string
    {
        return 'Nieuws';
    }

    public function overviewType(): string
    {
        return 'nieuwsoverzicht';
    }

    public function strips(): array
    {
        return ['hero'];
    }

    public function defaults(): array
    {
        return ['hero'];
    }
}
