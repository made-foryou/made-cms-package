<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Kinds\KindRules;

if (is_dir(__DIR__.'/../../src/Forms/Kinds')) {
    arch('the rules of a field kind extend the shared base')
        ->expect('Made\CmsPackage\Forms\Kinds')
        ->classes()
        ->toExtend(KindRules::class)
        ->ignoring(KindRules::class);

    arch('the rules of a field kind other than the shared base are final')
        ->expect('Made\CmsPackage\Forms\Kinds')
        ->classes()
        ->toBeFinal()
        ->ignoring(KindRules::class);

    arch('the rules of a field kind only describe and check: they never write, read rows or reach for facades')
        ->expect('Made\CmsPackage\Forms\Kinds')
        ->not->toUse([
            'Made\CmsPackage\Forms\Actions',
            'Made\CmsPackage\Forms\Models',
            'Made\CmsPackage\Forms\Builders',
            'Illuminate\Support\Facades',
            'Illuminate\Database',
        ]);
}
