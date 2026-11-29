<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Strips\Categorised;

use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripType;

final class Contact extends StripType
{
    public function key(): string
    {
        return 'contact';
    }

    public function category(): string
    {
        return 'Contact';
    }

    public function fields(): array
    {
        return [Text::make('kop')];
    }
}
