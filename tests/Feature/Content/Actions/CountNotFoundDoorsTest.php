<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\CountNotFoundDoors;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00:00'));
});

it('counts the dead doors of the last 30 days without a page or a redirect, and not the ignored ones', function (): void {
    NotFoundPath::factory()->at('/lid-worden-oud')->seen(CarbonImmutable::parse('2026-10-01 09:00:00'), CarbonImmutable::parse('2026-10-30 00:00:00'))->create();
    NotFoundPath::factory()->at('/te-oud')->seen(CarbonImmutable::parse('2026-10-01 09:00:00'), CarbonImmutable::parse('2026-10-29 23:59:59'))->create();
    NotFoundPath::factory()->at('/contact.html')->create();
    NotFoundPath::factory()->at('/wp-admin')->ignoredAt(CarbonImmutable::parse('2026-11-02 10:00:00'))->create();
    NotFoundPath::factory()->at('/jeugd')->create();
    NotFoundPath::factory()->at('/zomeractie')->create();
    Page::factory()->at('/jeugd')->create();
    Redirect::factory()->at('/zomeractie')->temporary('2026-08-31')->create();

    expect(CountNotFoundDoors::run())->toBe(2);
});
