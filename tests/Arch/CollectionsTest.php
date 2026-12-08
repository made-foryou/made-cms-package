<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Collections\Collections;

if (is_dir(__DIR__.'/../../src/Content/Collections')) {
    arch('the collection catalogue is final')
        ->expect(Collections::class)
        ->toBeFinal();

    arch('collection definitions only describe: they never write, dispatch or reach for facades')
        ->expect('Made\CmsPackage\Content\Collections')
        ->not->toUse([
            'Made\CmsPackage\Content\Actions',
            'Made\CmsPackage\Content\Events',
            'Illuminate\Support\Facades',
        ]);
}
