<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\TraceRedirect;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    app()->instance(SitePrefixes::class, new SitePrefixes(['', 'nl']));
});

function traced(Redirect $redirect, ?string $from = null): array
{
    $trace = TraceRedirect::run($redirect->link ?? throw new LogicException('No destination.'), $from === null ? null : PagePath::fromString($from));

    return [array_map(static fn (PagePath $path): string => $path->value, $trace->hops), $trace->end->id, $trace->loops];
}

it('follows the permanent redirects at addresses of the site to their end', function (): void {
    $page = Page::factory()->published()->at('/lid-worden')->create();
    $end = Redirect::factory()->at('/lid-worden-oud')->toPage($page)->create();
    Redirect::factory()->at('/aanmelden')->toUrl('https://ttvmerwestad.nl/lid-worden-oud')->create();
    $start = Redirect::factory()->at('/inschrijven')->toUrl('/Aanmelden?bron=poster')->create();

    expect(traced($start))->toBe([['/aanmelden', '/lid-worden-oud'], $end->link_id, false]);
});

it('stops at a temporary redirect, at an address under a prefix, and at an address without a redirect', function (string $to): void {
    Redirect::factory()->at('/actie')->toUrl('https://www.nttb.nl')->temporary()->create();
    Redirect::factory()->at('/oud')->toUrl('https://www.nttb.nl')->create();
    $start = Redirect::factory()->at('/start')->toUrl($to)->create();

    expect(traced($start))->toBe([[], $start->link_id, false]);
})->with(['/actie', '/nl/oud', '/nergens', 'https://www.nttb.nl/oud']);

it('knows a loop through the redirects, and one back to the address it starts from', function (): void {
    Redirect::factory()->at('/b')->toUrl('/c')->create();
    Redirect::factory()->at('/c')->toUrl('/b')->create();
    $start = Redirect::factory()->at('/a')->toUrl('/b')->create();
    $back = Link::factory()->create(['url' => '/a', 'target_key' => str_repeat('a', 64)]);

    expect(traced($start)[2])->toBeTrue()
        ->and(TraceRedirect::run($back, PagePath::fromString('/a'))->loops)->toBeTrue()
        ->and(TraceRedirect::run($back, PagePath::fromString('/a'))->hops)->toBe([]);
});

it('stops after the most steps it takes', function (): void {
    foreach (range(1, TraceRedirect::MAX_HOPS + 2) as $step) {
        Redirect::factory()->at("/stap-{$step}")->toUrl('/stap-'.($step + 1))->create();
    }

    [$hops, , $loops] = traced(Redirect::query()->atPath(PagePath::fromString('/stap-1'))->with('link')->sole());

    expect($hops)->toHaveCount(TraceRedirect::MAX_HOPS)
        ->and($loops)->toBeFalse();
});
