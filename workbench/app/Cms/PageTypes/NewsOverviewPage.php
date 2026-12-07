<?php

declare(strict_types=1);

namespace Workbench\App\Cms\PageTypes;

use Made\CmsPackage\Content\PageTypes\PageType;

/**
 * The page that lists the news of the club; the articles hang under it.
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

    public function description(): string
    {
        return 'De pagina met alle berichten. De berichten zelf staan eronder.';
    }

    public function strips(): array
    {
        return ['hero', 'tekst'];
    }
}
