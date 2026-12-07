<?php

declare(strict_types=1);

namespace Workbench\App\Cms\Collections;

use Made\CmsPackage\Content\Collections\Collection;

/**
 * The news of the club: articles under the page of the type "nieuwsoverzicht", with text and photos.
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
        return ['tekst', 'gallery'];
    }

    public function defaults(): array
    {
        return ['tekst'];
    }
}
