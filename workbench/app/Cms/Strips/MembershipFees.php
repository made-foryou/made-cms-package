<?php

declare(strict_types=1);

namespace Workbench\App\Cms\Strips;

use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\Money;
use Made\CmsPackage\Content\Strips\Fields\Number;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripType;

/**
 * What a membership of the club costs: the number of members, a fee once without cents and a price per group.
 */
final class MembershipFees extends StripType
{
    public function key(): string
    {
        return 'contributie';
    }

    public function label(): string
    {
        return 'Contributie';
    }

    public function description(): string
    {
        return 'Wat lid worden kost: per groep een bedrag per jaar.';
    }

    public function fields(): array
    {
        return [
            Heading::make('kop'),
            Number::make('leden')->min(0)->suffix('leden')->hint('Hoeveel leden de club nu heeft.'),
            Money::make('inschrijfgeld')->withoutCents()->min(0)->hint('Eenmalig, bij de eerste contributie.'),
            Items::make('tarieven', [
                Text::make('groep')->required(),
                Money::make('bedrag')->required()->min(0)->suffix('per jaar'),
            ])->itemLabel('Tarief'),
        ];
    }
}
