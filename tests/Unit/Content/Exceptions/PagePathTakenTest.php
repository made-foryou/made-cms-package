<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;

it('carries the address that is taken', function (): void {
    $taken = PagePathTaken::at(PagePath::fromString('/nieuws/uitslagen'));

    expect($taken->path->value)->toBe('/nieuws/uitslagen')
        ->and($taken->getMessage())->toBe('There is already a page at [/nieuws/uitslagen].');
});
