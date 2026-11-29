<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Strips\Categorised;

use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripType;

final class Intro extends StripType
{
    public function key(): string
    {
        return 'intro';
    }

    public function category(): string
    {
        return 'Kop van de pagina';
    }

    public function preview(): string
    {
        return 'cms/strips/intro.webp';
    }

    public function fields(): array
    {
        return [Text::make('kop')];
    }
}
