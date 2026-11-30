<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\FindRedirect;
use Made\CmsPackage\Content\Actions\MovePage;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectAnswer;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
});

function redirectAt(string $path): ?RedirectAnswer
{
    return FindRedirect::run(PagePath::fromString($path));
}

it('answers where a redirect to a page sends its visitors, also to a hidden page', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create(['hidden' => true]);
    $redirect = Redirect::factory()->at('/over')->toPage($page)->create();

    expect(redirectAt('/over'))->toEqual(new RedirectAnswer($redirect->id, 301, page: PagePath::fromString('/over-ons')));
});

it('answers an address as typed, and whether it is one of the site', function (): void {
    $elsewhere = Redirect::factory()->at('/nttb')->toUrl('https://www.nttb.nl')->temporary()->create();
    $here = Redirect::factory()->at('/oud-nieuws')->toUrl('/nieuws?jaar=2026')->create();

    expect(redirectAt('/nttb'))->toEqual(new RedirectAnswer($elsewhere->id, 302, url: 'https://www.nttb.nl', onSite: false))
        ->and(redirectAt('/oud-nieuws'))->toEqual(new RedirectAnswer($here->id, 301, url: '/nieuws?jaar=2026', onSite: true));
});

it('works up to and including the last day of a temporary redirect', function (): void {
    Redirect::factory()->at('/zomeractie')->toUrl('https://www.nttb.nl')->temporary('2026-08-31')->create();

    $this->travelTo(CarbonImmutable::parse('2026-08-31 23:59:00'));
    expect(redirectAt('/zomeractie'))->not->toBeNull();

    $this->travelTo(CarbonImmutable::parse('2026-09-01 00:00:00'));
    expect(redirectAt('/zomeractie'))->toBeNull();
});

it('answers nothing without a redirect, at a page, or for a page a visitor cannot open', function (): void {
    Page::factory()->published()->at('/over-ons')->create();
    Redirect::factory()->at('/concept-oud')->toPage(Page::factory()->at('/concept')->create())->create();
    $gone = Page::factory()->published()->at('/weg')->create();
    Redirect::factory()->at('/weg-oud')->toPage($gone)->create();
    $gone->forceDelete();

    expect(redirectAt('/bestaat-niet'))->toBeNull()
        ->and(redirectAt('/over-ons'))->toBeNull()
        ->and(redirectAt('/concept-oud'))->toBeNull()
        ->and(redirectAt('/weg-oud'))->toBeNull();
});

it('follows the page it goes to when that page moves', function (): void {
    $club = Page::factory()->published()->at('/club')->create(['slug' => 'club']);
    $team = Page::factory()->published()->at('/team')->create(['slug' => 'team']);
    Redirect::factory()->at('/ploeg')->toPage($team)->create();

    MovePage::run($team, $club->id);

    expect(redirectAt('/ploeg')?->page?->value)->toBe('/club/team');
});
