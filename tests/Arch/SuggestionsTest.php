<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Suggestions\AltTextSource;
use Made\CmsPackage\Content\Suggestions\DescriptionSource;

arch('the sources of a description in Google are description sources')
    ->expect('Made\CmsPackage\Content\Suggestions')
    ->classes()
    ->toImplement(DescriptionSource::class)
    ->ignoring([DescriptionSource::class, AltTextSource::class, 'Made\CmsPackage\Content\Suggestions\FileNameAltTextSource']);

arch('the sources of an alt text are alt text sources')
    ->expect('Made\CmsPackage\Content\Suggestions\FileNameAltTextSource')
    ->toImplement(AltTextSource::class);

arch('the sources of suggestions are final')
    ->expect('Made\CmsPackage\Content\Suggestions')
    ->classes()
    ->toBeFinal()
    ->ignoring([DescriptionSource::class, AltTextSource::class]);

arch('the sources of suggestions are readonly')
    ->expect('Made\CmsPackage\Content\Suggestions')
    ->classes()
    ->toBeReadonly()
    ->ignoring([DescriptionSource::class, AltTextSource::class]);

// A source only reads what a page or a file holds; it proposes, the editor decides and an Action stores.
arch('the sources of suggestions only read: they never dispatch or reach for facades')
    ->expect('Made\CmsPackage\Content\Suggestions')
    ->not->toUse([
        'Made\CmsPackage\Content\Events',
        'Illuminate\Support\Facades',
    ]);
