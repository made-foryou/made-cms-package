<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Strips;

use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\StripType;

/**
 * A strip type with headings that have a style apart from their level: one of its own, an h1 that can look like
 * another level or be no heading at all, and one in every card.
 */
final class Poster extends StripType
{
    public function key(): string
    {
        return 'poster';
    }

    public function fields(): array
    {
        return [
            Heading::make('kop')->tag('h1')->tags(['h1', 'h2', 'span'])->styles(['h1', 'h2', 'h3']),
            Items::make('kaarten', [Heading::make('titel')->tag('h3')->styles(['h2', 'h3'])]),
        ];
    }
}
