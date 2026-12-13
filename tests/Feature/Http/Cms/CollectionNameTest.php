<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Http\Cms\CollectionName;

it('names a collection by its label', function (): void {
    useCollections();

    expect(CollectionName::of(app(Collections::class), 'nieuws'))->toBe('Nieuws');
});

it('names a collection the site no longer defines by its key', function (): void {
    useCollections();

    expect(CollectionName::of(app(Collections::class), 'blog'))->toBe('blog');
});
