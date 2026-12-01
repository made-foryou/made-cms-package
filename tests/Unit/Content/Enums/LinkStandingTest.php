<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Enums\PageStatus;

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

it('counts only what a visitor cannot reach and nothing brings back as broken', function (): void {
    expect(array_map(fn (LinkStanding $standing): bool => $standing->isBroken(), array_column(LinkStanding::cases(), null, 'value')))->toBe([
        'works' => false,
        'unchecked' => false,
        'cannot_check' => false,
        'draft' => false,
        'broken' => true,
        'in_bin' => true,
        'gone' => true,
    ]);
});
