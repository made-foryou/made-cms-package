<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\PageTypes\PageTypes;
use Made\CmsPackage\Content\Strips\StripTypes;

it('ships a valid example collection in the workbench', function (): void {
    $workbench = __DIR__.'/../../../workbench/app/Cms';
    $strips = StripTypes::discover($workbench.'/Strips', 'Workbench\App\Cms\Strips');
    $pages = PageTypes::discover($workbench.'/PageTypes', 'Workbench\App\Cms\PageTypes', $strips);
    $catalogue = Collections::discover($workbench.'/Collections', 'Workbench\App\Cms\Collections', $pages, $strips);

    expect(array_map(static fn (Collection $collection): string => $collection->key(), $catalogue->all()))->toBe(['nieuws'])
        ->and($catalogue->find('nieuws')->overviewType())->toBe('nieuwsoverzicht');
});
