<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Enums\PageStatus;

it('calls an article live once it is on the site, also when a publication of its draft is planned', function (?string $publishAt): void {
    expect(ArticleState::of(PageStatus::Published, $publishAt === null ? null : CarbonImmutable::parse($publishAt)))
        ->toBe(ArticleState::Live);
})->with([null, '2026-11-01 09:00']);

it('calls an article that was never published planned while a moment is chosen', function (): void {
    expect(ArticleState::of(PageStatus::Draft, CarbonImmutable::parse('2026-11-01 09:00')))->toBe(ArticleState::Planned);
});

it('calls an article that was never published and is not planned a draft', function (): void {
    expect(ArticleState::of(PageStatus::Draft, null))->toBe(ArticleState::Draft);
});

it('says whether visitors see an article yet', function (): void {
    expect(ArticleState::Live->isOnSite())->toBeTrue()
        ->and(ArticleState::Planned->isOnSite())->toBeFalse()
        ->and(ArticleState::Draft->isOnSite())->toBeFalse();
});

it('says an article was taken off the site once it is no longer published but has the date of a publication', function (): void {
    $dated = CarbonImmutable::parse('2026-10-15 09:00');

    expect(ArticleState::takenOff(PageStatus::Draft, $dated))->toBeTrue()
        ->and(ArticleState::takenOff(PageStatus::Draft, null))->toBeFalse()
        ->and(ArticleState::takenOff(PageStatus::Published, $dated))->toBeFalse()
        ->and(ArticleState::takenOff(PageStatus::Published, null))->toBeFalse();
});

it('says a page stood on the site while it is published or once it was taken off it', function (): void {
    $dated = CarbonImmutable::parse('2026-10-15 09:00');

    expect(ArticleState::wasOnSite(PageStatus::Published, null))->toBeTrue()
        ->and(ArticleState::wasOnSite(PageStatus::Published, $dated))->toBeTrue()
        ->and(ArticleState::wasOnSite(PageStatus::Draft, $dated))->toBeTrue()
        ->and(ArticleState::wasOnSite(PageStatus::Draft, null))->toBeFalse();
});
