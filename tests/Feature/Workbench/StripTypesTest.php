<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Strips\StripType;
use Made\CmsPackage\Content\Strips\StripTypes;

it('ships valid example strip types in the workbench', function (): void {
    $catalogue = StripTypes::discover(__DIR__.'/../../../workbench/app/Cms/Strips', 'Workbench\App\Cms\Strips');

    // By category, then by label: Hero; Fotogalerij, Kaarten; and Contributie, Downloads, Kolommen, Laatste nieuws and
    // Tekst under "Overig".
    expect(array_map(static fn (StripType $type): string => $type->key(), $catalogue->all()))
        ->toBe(['hero', 'gallery', 'cards', 'contributie', 'downloads', 'kolommen', 'laatste-nieuws', 'tekst']);
});

it('ships a picture for every example strip type that names one', function (): void {
    $catalogue = StripTypes::discover(__DIR__.'/../../../workbench/app/Cms/Strips', 'Workbench\App\Cms\Strips');

    $previews = array_filter(array_map(static fn (StripType $type): ?string => $type->preview(), $catalogue->all()));

    expect(array_values($previews))->toBe(['cms/strips/hero.webp', 'cms/strips/cards.webp']);

    foreach ($previews as $preview) {
        expect(getimagesize(__DIR__.'/../../../workbench/public/'.$preview))->toBeArray();
    }
});
