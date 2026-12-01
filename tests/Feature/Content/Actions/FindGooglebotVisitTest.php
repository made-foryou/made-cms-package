<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\FindGooglebotVisit;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-02 10:00:00'));
});

function googlebotAt(string $path, int $daysAgo, string $prefix = '', HitOutcome $outcome = HitOutcome::Page, VisitSource $source = VisitSource::Googlebot): void
{
    AddressHit::factory()->at($path, $prefix)->outcome($outcome)->daysAgo($daysAgo)->from($source, '')->hits(1)->create();
}

it('finds the last day Googlebot fetched a page, in any route group', function (): void {
    $page = Page::factory()->published()->at('/teams')->create();
    googlebotAt('/teams', 9);
    googlebotAt('/teams', 3, 'en');

    expect(FindGooglebotVisit::run($page)?->toDateString())->toBe('2026-11-29');
});

it('leaves out other robots, people, other outcomes and other pages', function (): void {
    $page = Page::factory()->published()->at('/teams')->create();
    googlebotAt('/teams', 1, source: VisitSource::Bot);
    googlebotAt('/teams', 1, outcome: HitOutcome::NotFound);
    googlebotAt('/locatie', 1);

    expect(FindGooglebotVisit::run($page))->toBeNull();
});

it('knows no visit of a page without an address', function (): void {
    $page = Page::factory()->create();
    $page->route()->delete();

    expect(FindGooglebotVisit::run($page->fresh() ?? $page))->toBeNull();
});
