<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Enums\StripPresence;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;

it('judges a page as a visitor finds it', function (?PageStatus $page, bool $inBin, LinkStanding $standing): void {
    expect(LinkStanding::of(LinkKind::Page, null, $page, $inBin))->toBe($standing);
})->with([
    'published' => [PageStatus::Published, false, LinkStanding::Works],
    'a draft' => [PageStatus::Draft, false, LinkStanding::Draft],
    'in the bin' => [PageStatus::Published, true, LinkStanding::InBin],
    'a draft in the bin' => [PageStatus::Draft, true, LinkStanding::InBin],
    'gone for good' => [null, false, LinkStanding::Gone],
]);

it('takes an address as its check left it', function (?LinkCheckStatus $check, LinkStanding $standing): void {
    expect(LinkStanding::of(LinkKind::Address, $check))->toBe($standing);
})->with([
    'never checked' => [null, LinkStanding::Unchecked],
    'works' => [LinkCheckStatus::Works, LinkStanding::Works],
    'broken' => [LinkCheckStatus::Broken, LinkStanding::Broken],
    'cannot check' => [LinkCheckStatus::CannotCheck, LinkStanding::CannotCheck],
]);

it('takes an email and a phone number as working, whatever a check says', function (LinkKind $kind): void {
    expect(LinkStanding::of($kind, null))->toBe(LinkStanding::Works)
        ->and(LinkStanding::of($kind, LinkCheckStatus::Broken))->toBe(LinkStanding::Works);
})->with([LinkKind::Email, LinkKind::Phone]);

it('takes a file as working while it is in the library', function (): void {
    expect(LinkStanding::of(LinkKind::File, null))->toBe(LinkStanding::Works)
        ->and(LinkStanding::of(LinkKind::File, null, fileGone: true))->toBe(LinkStanding::Gone);
});

it('judges a strip by its page first, then by the strip', function (?PageStatus $page, bool $inBin, ?StripPresence $strip, LinkStanding $standing): void {
    expect(LinkStanding::of(LinkKind::Strip, null, $page, $inBin, strip: $strip))->toBe($standing);
})->with([
    'shown' => [PageStatus::Published, false, StripPresence::Shown, LinkStanding::Works],
    'only in the draft' => [PageStatus::Published, false, StripPresence::Draft, LinkStanding::Draft],
    'hidden' => [PageStatus::Published, false, StripPresence::Hidden, LinkStanding::Hidden],
    'gone' => [PageStatus::Published, false, StripPresence::Gone, LinkStanding::Gone],
    'on a draft' => [PageStatus::Draft, false, StripPresence::Shown, LinkStanding::Draft],
    'on a hidden strip of a draft' => [PageStatus::Draft, false, StripPresence::Hidden, LinkStanding::Draft],
    'on a page in the bin' => [PageStatus::Published, true, StripPresence::Shown, LinkStanding::InBin],
    'on a page gone for good' => [null, false, null, LinkStanding::Gone],
]);

it('counts only what a visitor cannot reach and nothing brings back as broken', function (): void {
    expect(array_map(fn (LinkStanding $standing): bool => $standing->isBroken(), array_column(LinkStanding::cases(), null, 'value')))->toBe([
        'works' => false,
        'unchecked' => false,
        'cannot_check' => false,
        'draft' => false,
        'broken' => true,
        'in_bin' => true,
        'gone' => true,
        'hidden' => true,
    ]);
});

it('judges a link loaded with its page, also one in the bin', function (Closure $link, LinkStanding $standing): void {
    expect(LinkStanding::ofLink($link()))->toBe($standing);
})->with([
    'a published page' => [fn (): Link => linkToPageIn(PageStatus::Published), LinkStanding::Works],
    'a draft' => [fn (): Link => linkToPageIn(PageStatus::Draft), LinkStanding::Draft],
    'a page in the bin' => [fn (): Link => linkToPageIn(PageStatus::Published, inBin: true), LinkStanding::InBin],
    'a page gone for good' => [fn (): Link => (new Link)->forceFill(['kind' => LinkKind::Page])->setRelation('page', null), LinkStanding::Gone],
    'a file' => [fn (): Link => (new Link)->forceFill(['kind' => LinkKind::File, 'media_id' => 5]), LinkStanding::Works],
    'a file that is gone' => [fn (): Link => (new Link)->forceFill(['kind' => LinkKind::File, 'media_id' => null]), LinkStanding::Gone],
    'a strip on a published page' => [fn (): Link => linkToStripOn([storedStrip('cards', id: 'a')]), LinkStanding::Works],
    'a hidden strip' => [fn (): Link => linkToStripOn([storedStrip('cards', id: 'a', visible: false)]), LinkStanding::Hidden],
    'a strip that left the page' => [fn (): Link => linkToStripOn([storedStrip('cards', id: 'b')]), LinkStanding::Gone],
    'a strip on a page gone for good' => [fn (): Link => (new Link)->forceFill(['kind' => LinkKind::Strip, 'strip_id' => 'a'])->setRelation('page', null), LinkStanding::Gone],
    'a broken address' => [fn (): Link => (new Link)->forceFill(['kind' => LinkKind::Address, 'url' => 'https://oud-forum.example', 'check_status' => LinkCheckStatus::Broken]), LinkStanding::Broken],
]);

function linkToPageIn(PageStatus $status, bool $inBin = false): Link
{
    $page = (new Page)->forceFill(['status' => $status, 'deleted_at' => $inBin ? now() : null]);

    return (new Link)->forceFill(['kind' => LinkKind::Page])->setRelation('page', $page);
}

/**
 * @param  list<array<string, mixed>>  $strips
 */
function linkToStripOn(array $strips): Link
{
    useStripTypes();
    $page = (new Page)->forceFill(['status' => PageStatus::Published, 'strips' => $strips]);

    return (new Link)->forceFill(['kind' => LinkKind::Strip, 'strip_id' => 'a'])->setRelation('page', $page);
}
