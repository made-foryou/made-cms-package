<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Menus\Menus;

arch('the menu catalogue is final and only describes: it never writes, dispatches or reaches for facades')
    ->expect(Menus::class)
    ->toBeFinal()
    ->not->toUse([
        'Made\CmsPackage\Content\Actions',
        'Made\CmsPackage\Content\Events',
        'Illuminate\Support\Facades',
    ]);
