<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\MatchAddressToFile;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Support\MediaLink;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.example']);
});

function matchedToFile(string $url): ?LinkTarget
{
    return MatchAddressToFile::run(LinkTarget::from(['url' => $url]) ?? throw new LogicException('No destination.'));
}

it('makes the lasting link of a document that document, as "Link kopiëren" gives it or typed as a path', function (): void {
    $file = Media::factory()->document()->create(['name' => 'reglement']);

    foreach ([MediaLink::url($file->ulid, 'reglement'), '/made-cms/file/'.$file->ulid.'/oude-naam', 'http://www.ttvmerwestad.example/made-cms/file/'.$file->ulid] as $url) {
        expect(matchedToFile($url)?->mediaId)->toBe($file->id);
    }
});

it('leaves every other address as it is', function (Closure $url): void {
    $address = $url();

    expect(matchedToFile($address)?->url)->toBe($address);
})->with([
    'a photo' => [fn (): string => MediaLink::url(Media::factory()->create()->ulid, 'team')],
    'a video' => [fn (): string => MediaLink::url(Media::factory()->video()->create()->ulid, 'finale')],
    'a file that is gone' => [fn (): string => '/made-cms/file/01jbx3m5zq8w2p4r6t8v0x2z4b/reglement'],
    'a page in the document' => [fn (): string => MediaLink::url(Media::factory()->document()->create()->ulid, 'reglement').'#page=3'],
    'the same address on another site' => [fn (): string => 'https://andere-club.example/made-cms/file/'.Media::factory()->document()->create()->ulid],
    'a path of the site' => [fn (): string => '/lid-worden'],
]);

it('asks nothing for an address that is no lasting link', function (): void {
    DB::enableQueryLog();

    matchedToFile('/lid-worden');
    matchedToFile('https://www.nttb.example');

    expect(DB::getQueryLog())->toBe([]);
});
