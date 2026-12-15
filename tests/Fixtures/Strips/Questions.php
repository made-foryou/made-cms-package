<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Strips;

use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripType;

/**
 * Questions with rich text as their answers: rich text inside a list.
 */
final class Questions extends StripType
{
    public function key(): string
    {
        return 'vragen';
    }

    public function label(): string
    {
        return 'Vragen';
    }

    public function fields(): array
    {
        return [Items::make('vragen', [Text::make('vraag'), RichText::make('antwoord')])];
    }
}
