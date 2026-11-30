<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\AddressOnSite;
use Made\CmsPackage\Content\Data\SitePrefixes;

beforeEach(function (): void {
    config(['app.url' => 'https://www.ttvmerwestad.nl']);
});

it('reads an address of the site as the path within its route group', function (string $address, ?string $path, string $prefix = ''): void {
    $read = AddressOnSite::of($address, new SitePrefixes(['', 'nl', 'nl/jeugd']));

    expect($read?->path->value)->toBe($path)
        ->and($read?->prefix)->toBe($path === null ? null : $prefix);
})->with([
    'a path' => ['/Lid-Worden/', '/lid-worden'],
    'a full address of the site' => ['https://ttvmerwestad.nl/lid-worden', '/lid-worden'],
    'with a query and an anchor' => ['/lid-worden?bron=poster#kosten', '/lid-worden'],
    'encoded' => ['/caf%C3%A9', '/café'],
    'under a prefix' => ['/nl/lid-worden', '/lid-worden', 'nl'],
    'the home page under a prefix' => ['/NL', '/', 'nl'],
    'under the longest prefix that fits' => ['/nl/jeugd/teams', '/teams', 'nl/jeugd'],
    'a path that only starts like a prefix' => ['/nlx/teams', '/nlx/teams'],
    'another site' => ['https://www.nttb.nl/lid-worden', null],
    'an anchor' => ['#kosten', null],
    'no address' => ['javascript:alert(1)', null],
    'no path it can read' => ['/%FF', null],
]);
