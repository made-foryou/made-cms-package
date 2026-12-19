<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\CountNotFoundDoors;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00:00'));
});

it('counts the dead doors of the last 30 days without a page or a redirect, and not the ignored ones', function (): void {
    NotFoundPath::factory()->at('/lid-worden-oud')->seen(CarbonImmutable::parse('2026-10-01 09:00:00'), CarbonImmutable::parse('2026-10-30 00:00:00'))->create();
    AddressHit::factory()->at('/lid-worden-oud')->outcome(HitOutcome::NotFound)->daysAgo(29)->from(VisitSource::Direct)->create();
    NotFoundPath::factory()->at('/te-oud')->seen(CarbonImmutable::parse('2026-10-01 09:00:00'), CarbonImmutable::parse('2026-10-29 23:59:59'))->create();
    NotFoundPath::factory()->at('/contact.html')->create();
    AddressHit::factory()->at('/contact.html')->outcome(HitOutcome::NotFound)->daysAgo(1)->from(VisitSource::Google)->create();
    NotFoundPath::factory()->at('/oude-agenda')->ignoredAt(CarbonImmutable::parse('2026-11-02 10:00:00'))->create();
    NotFoundPath::factory()->at('/jeugd')->create();
    NotFoundPath::factory()->at('/zomeractie')->create();
    Page::factory()->at('/jeugd')->create();
    Redirect::factory()->at('/zomeractie')->temporary('2026-08-31')->create();

    expect(CountNotFoundDoors::run())->toBe(2);
});

it('does not count the dead doors only bots tried, but counts the ones Googlebot fetched', function (): void {
    NotFoundPath::factory()->at('/oude-feed')->create();
    AddressHit::factory()->at('/oude-feed')->outcome(HitOutcome::NotFound)->daysAgo(1)->from(VisitSource::Bot)->hits(31)->create();
    NotFoundPath::factory()->at('/zonder-bezoek')->create();
    NotFoundPath::factory()->at('/oude-route')->create();
    AddressHit::factory()->at('/oude-route')->outcome(HitOutcome::NotFound)->daysAgo(1)->from(VisitSource::Googlebot)->create();

    expect(CountNotFoundDoors::run())->toBe(1);
});
