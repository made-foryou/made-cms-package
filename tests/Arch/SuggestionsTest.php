<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Suggestions\AltTextSource;
use Made\CmsPackage\Content\Suggestions\DescriptionSource;
use Made\CmsPackage\Content\Suggestions\RedirectTargetSource;

arch('the sources of a description in Google are description sources')
    ->expect('Made\CmsPackage\Content\Suggestions')
    ->classes()
    ->toImplement(DescriptionSource::class)
    ->ignoring([
        DescriptionSource::class, AltTextSource::class, RedirectTargetSource::class,
        'Made\CmsPackage\Content\Suggestions\FileNameAltTextSource',
        'Made\CmsPackage\Content\Suggestions\FormerAddressRedirectTargetSource',
        'Made\CmsPackage\Content\Suggestions\BotPathRedirectTargetSource',
        'Made\CmsPackage\Content\Suggestions\NameRedirectTargetSource',
        'Made\CmsPackage\Content\Suggestions\AboveRedirectTargetSource',
    ]);

arch('the sources of an alt text are alt text sources')
    ->expect('Made\CmsPackage\Content\Suggestions\FileNameAltTextSource')
    ->toImplement(AltTextSource::class);

arch('the sources of a destination of a dead door are redirect target sources')
    ->expect([
        'Made\CmsPackage\Content\Suggestions\FormerAddressRedirectTargetSource',
        'Made\CmsPackage\Content\Suggestions\BotPathRedirectTargetSource',
        'Made\CmsPackage\Content\Suggestions\NameRedirectTargetSource',
        'Made\CmsPackage\Content\Suggestions\AboveRedirectTargetSource',
    ])
    ->toImplement(RedirectTargetSource::class);

arch('the sources of suggestions are final')
    ->expect('Made\CmsPackage\Content\Suggestions')
    ->classes()
    ->toBeFinal()
    ->ignoring([DescriptionSource::class, AltTextSource::class, RedirectTargetSource::class]);

arch('the sources of suggestions are readonly')
    ->expect('Made\CmsPackage\Content\Suggestions')
    ->classes()
    ->toBeReadonly()
    ->ignoring([DescriptionSource::class, AltTextSource::class, RedirectTargetSource::class]);

// A source only reads what a page or a file holds; it proposes, the editor decides and an Action stores.
arch('the sources of suggestions only read: they never dispatch or reach for facades')
    ->expect('Made\CmsPackage\Content\Suggestions')
    ->not->toUse([
        'Made\CmsPackage\Content\Events',
        'Illuminate\Support\Facades',
    ]);
