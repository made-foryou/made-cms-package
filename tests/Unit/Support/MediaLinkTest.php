<?php

declare(strict_types=1);

use Made\CmsPackage\Support\MediaLink;

it('builds the lasting link of a file from the configured url, never from the host of the request', function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);

    expect(MediaLink::url('01jbx3m5zq8w2p4r6t8v0x2z4b', 'wedstrijdschema'))
        ->toBe('https://ttvmerwestad.nl/made-cms/file/01jbx3m5zq8w2p4r6t8v0x2z4b/wedstrijdschema');
});

it('reads the file a lasting link leads to, with and without its name', function (string $path, ?string $key): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);

    expect(MediaLink::key($path))->toBe($key);
})->with([
    'a lasting link' => ['/made-cms/file/01jbx3m5zq8w2p4r6t8v0x2z4b/wedstrijdschema', '01jbx3m5zq8w2p4r6t8v0x2z4b'],
    'another name' => ['/made-cms/file/01jbx3m5zq8w2p4r6t8v0x2z4b/oud%20schema', '01jbx3m5zq8w2p4r6t8v0x2z4b'],
    'without a name' => ['/made-cms/file/01jbx3m5zq8w2p4r6t8v0x2z4b', '01jbx3m5zq8w2p4r6t8v0x2z4b'],
    'a page in the file' => ['/made-cms/file/01jbx3m5zq8w2p4r6t8v0x2z4b/wedstrijdschema#page=3', null],
    'a query' => ['/made-cms/file/01jbx3m5zq8w2p4r6t8v0x2z4b/wedstrijdschema?x=1', null],
    'more than a name' => ['/made-cms/file/01jbx3m5zq8w2p4r6t8v0x2z4b/map/wedstrijdschema', null],
    'a key that is none' => ['/made-cms/file/wedstrijdschema', null],
    'another address' => ['/made-cms/media', null],
]);

it('reads the lasting link of a site that lives in a folder of its domain', function (): void {
    config(['app.url' => 'https://example.com/club/']);

    expect(MediaLink::key('/club/made-cms/file/01jbx3m5zq8w2p4r6t8v0x2z4b/wedstrijdschema'))->toBe('01jbx3m5zq8w2p4r6t8v0x2z4b')
        ->and(MediaLink::key('/made-cms/file/01jbx3m5zq8w2p4r6t8v0x2z4b/wedstrijdschema'))->toBeNull();
});

it('keeps the folder of a site that lives in a folder of its domain', function (): void {
    config(['app.url' => 'https://example.com/club/']);

    expect(MediaLink::url('01jbx3m5zq8w2p4r6t8v0x2z4b', 'wedstrijdschema'))
        ->toBe('https://example.com/club/made-cms/file/01jbx3m5zq8w2p4r6t8v0x2z4b/wedstrijdschema');
});
