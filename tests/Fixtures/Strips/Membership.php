<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Strips;

use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\Money;
use Made\CmsPackage\Content\Strips\Fields\Number;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripType;

/**
 * What a membership costs: numbers and amounts, also in a list.
 */
final class Membership extends StripType
{
    public function key(): string
    {
        return 'membership';
    }

    public function fields(): array
    {
        return [
            Text::make('kop'),
            Number::make('leden')->required()->min(0)->max(5000)->suffix('leden'),
            Money::make('inschrijfgeld')->withoutCents()->min(0),
            Items::make('tarieven', [
                Text::make('groep'),
                Money::make('bedrag')->required()->min(0)->max(1000)->suffix('per jaar'),
            ]),
        ];
    }
}
