<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ListAddressLinks;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    app()->instance(SitePrefixes::class, new SitePrefixes(['', 'nl']));
});

function addressLink(string $url): Link
{
    return Link::factory()->create(['target_key' => LinkTarget::from(['url' => $url])?->key(), 'url' => $url]);
}

it('finds the links whose address on the site is exactly the address', function (): void {
    $matching = array_map(addressLink(...), [
        '/lid-worden-oud',
        '/Lid-Worden-Oud/',
        'https://ttvmerwestad.nl/lid-worden-oud',
        'https://www.ttvmerwestad.nl/lid-worden-oud',
        '/lid%2Dworden%2Doud',
    ]);
    array_map(addressLink(...), [
        '/lid-worden-oud?bron=poster',
        '/lid-worden-oud#formulier',
        '/nl/lid-worden-oud',
        'https://www.nttb.nl/lid-worden-oud',
        '/lid-worden-oud/stap-2',
        'mailto:lid-worden-oud@example.com',
    ]);
    Link::factory()->toPage(Page::factory()->create())->create();

    expect(array_map(static fn (Link $link): int => $link->id, ListAddressLinks::run(PagePath::fromString('/lid-worden-oud'))))
        ->toBe(array_map(static fn (Link $link): int => $link->id, $matching));
});
