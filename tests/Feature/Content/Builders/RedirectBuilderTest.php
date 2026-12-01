<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

it('finds the redirect at an address, never a page there', function (): void {
    Page::factory()->at('/over-ons')->create();
    $redirect = Redirect::factory()->at('/over')->create();

    expect(Redirect::query()->atPath(PagePath::fromString('/Over/'))->sole()->is($redirect))->toBeTrue()
        ->and(Redirect::query()->atPath(PagePath::fromString('/over-ons'))->exists())->toBeFalse();
});

it('works through the whole of its last day, and not the day after', function (): void {
    $permanent = Redirect::factory()->create();
    $untilEnd = Redirect::factory()->temporary('2026-08-31')->create();
    $withoutEnd = Redirect::factory()->temporary()->create();

    expect(Redirect::query()->active(CarbonImmutable::parse('2026-08-31 23:59:59'))->orderBy('id')->get()->modelKeys())
        ->toBe([$permanent->id, $untilEnd->id, $withoutEnd->id])
        ->and(Redirect::query()->active(CarbonImmutable::parse('2026-09-01 00:00:00'))->orderBy('id')->get()->modelKeys())
        ->toBe([$permanent->id, $withoutEnd->id]);
});

it('knows the redirects nobody used since a moment', function (): void {
    $never = Redirect::factory()->create();
    $yesterday = Redirect::factory()->create(['last_used_at' => '2026-11-29 23:59:00']);
    Redirect::factory()->create(['last_used_at' => '2026-11-30 00:00:00']);

    expect(Redirect::query()->notUsedSince(CarbonImmutable::parse('2026-11-30 00:00:00'))->orderBy('id')->get()->modelKeys())
        ->toBe([$never->id, $yesterday->id]);
});

it('finds the redirects that send their visitors to a destination', function (): void {
    $page = Page::factory()->published()->at('/locatie')->create();
    $first = Redirect::factory()->toPage($page)->create();
    $second = Redirect::factory()->toPage($page)->create();
    Redirect::factory()->create();

    expect(Redirect::query()->pointingAt($first->link)->orderBy('id')->get()->modelKeys())->toBe([$first->id, $second->id]);
});

it('finds the redirects by how they came about', function (): void {
    Redirect::factory()->create();
    $moved = Redirect::factory()->origin(RedirectOrigin::Moved)->create();

    expect(Redirect::query()->ofOrigin(RedirectOrigin::Moved)->get()->modelKeys())->toBe([$moved->id]);
});

it('finds the redirects at an address a page had', function (): void {
    $page = Page::factory()->create();
    $own = Redirect::factory()->fromPage($page)->create();
    Redirect::factory()->fromPage(Page::factory()->create())->create();
    Redirect::factory()->create();

    expect(Redirect::query()->fromPage($page)->get()->modelKeys())->toBe([$own->id]);
});

it('knows the redirects nobody used for a year: used before, or never and made before', function (): void {
    $usedLongAgo = Redirect::factory()->create(['created_at' => '2024-03-01 10:00:00', 'last_used_at' => '2025-11-29 10:00:00']);
    $neverAndOld = Redirect::factory()->create(['created_at' => '2025-11-29 10:00:00']);
    Redirect::factory()->create(['created_at' => '2025-12-01 10:00:00']);
    Redirect::factory()->create(['created_at' => '2024-03-01 10:00:00', 'last_used_at' => '2026-11-20 10:00:00']);

    expect(Redirect::query()->idleSince(CarbonImmutable::parse('2025-11-30 10:00:00'))->orderBy('id')->get()->modelKeys())
        ->toBe([$usedLongAgo->id, $neverAndOld->id]);
});

it('finds the redirects that send their visitors to any of several destinations', function (): void {
    $first = Redirect::factory()->toUrl('/lid-worden-oud')->create();
    $second = Redirect::factory()->toUrl('https://ttvmerwestad.nl/lid-worden-oud')->create();
    Redirect::factory()->create();

    expect(Redirect::query()->pointingAt($first->link, $second->link)->orderBy('id')->get()->modelKeys())->toBe([$first->id, $second->id]);
});
