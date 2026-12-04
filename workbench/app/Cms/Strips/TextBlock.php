<?php

declare(strict_types=1);

namespace Workbench\App\Cms\Strips;

use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\StripType;

/**
 * A heading with running text that takes sub-headings below its own heading, and tables: opening hours, prices or a
 * comparison. Its heading has a style apart from its level, so an editor can make it look like a sub-heading.
 */
final class TextBlock extends StripType
{
    public function key(): string
    {
        return 'tekst';
    }

    public function label(): string
    {
        return 'Tekst';
    }

    public function description(): string
    {
        return 'Een kop met tekst, ook met een tabel: openingstijden, prijzen of een vergelijking.';
    }

    public function fields(): array
    {
        return [
            Heading::make('kop')->styles(['h2', 'h3']),
            RichText::make('tekst')->tables()->headings(['h3', 'h4']),
        ];
    }
}
