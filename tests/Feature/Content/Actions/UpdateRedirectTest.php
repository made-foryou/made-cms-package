<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Content\Actions\UpdateRedirect;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectChanges;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Events\RedirectUpdated;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    app()->instance(SitePrefixes::class, new SitePrefixes(['']));
    $this->travelTo(CarbonImmutable::parse('2026-11-30 10:00:00'));
});

/**
 * @param  array<string, mixed>  $to
 */
function redirectChanges(string $from, array $to, RedirectType $type = RedirectType::Permanent, ?string $endsOn = null): RedirectChanges
{
    return new RedirectChanges(
        PagePath::fromString($from),
        LinkTarget::from($to) ?? throw new LogicException('No destination.'),
        $type,
        $endsOn === null ? null : CarbonImmutable::parse($endsOn),
    );
}

it('changes the address, the destination and how long a redirect lasts', function (): void {
    Event::fake([RedirectUpdated::class]);
    $page = Page::factory()->published()->at('/lid-worden')->create();
    $redirect = Redirect::factory()->at('/zomeractie')->toPage($page)->create();

    $changed = UpdateRedirect::run($redirect, redirectChanges('/Winteractie', ['url' => 'https://www.nttb.nl'], RedirectType::Temporary, '2027-02-28'));

    expect($changed->route?->path)->toBe('/winteractie')
        ->and($changed->link?->url)->toBe('https://www.nttb.nl')
        ->and($changed->type)->toBe(RedirectType::Temporary)
        ->and($changed->refresh()->ends_on?->toDateString())->toBe('2027-02-28')
        ->and(Redirect::query()->atPath(PagePath::fromString('/zomeractie'))->exists())->toBeFalse();

    Event::assertDispatched(RedirectUpdated::class);
});

it('keeps its own address and a last day that passed, but refuses a new day that passed', function (): void {
    $redirect = Redirect::factory()->at('/zomeractie')->toUrl('https://www.nttb.nl')->temporary('2026-08-31')->create();

    $kept = UpdateRedirect::run($redirect, redirectChanges('/zomeractie', ['url' => '/contact'], RedirectType::Temporary, '2026-08-31'));

    expect($kept->link?->url)->toBe('/contact')
        ->and(fn (): Redirect => UpdateRedirect::run($redirect, redirectChanges('/zomeractie', ['url' => '/contact'], RedirectType::Temporary, '2026-11-01')))
        ->toThrow(RedirectRefused::class, 'Deze dag is al voorbij.');
});

it('refuses the address of another redirect and a loop through other redirects', function (): void {
    $redirect = Redirect::factory()->at('/a')->toUrl('https://www.nttb.nl')->create();
    Redirect::factory()->at('/b')->toUrl('/a')->create();

    expect(fn (): Redirect => UpdateRedirect::run($redirect, redirectChanges('/b', ['url' => '/contact'])))->toThrow(RedirectRefused::class, '/b stuurt al door naar /a.')
        ->and(fn (): Redirect => UpdateRedirect::run($redirect, redirectChanges('/a', ['url' => '/b'])))->toThrow(RedirectRefused::class, 'Dit maakt een lus.')
        ->and($redirect->refresh()->link?->url)->toBe('https://www.nttb.nl');
});

it('drops the last day of a redirect made permanent', function (): void {
    $redirect = Redirect::factory()->at('/actie')->toUrl('https://www.nttb.nl')->temporary('2026-12-31')->create();

    expect(UpdateRedirect::run($redirect, redirectChanges('/actie', ['url' => 'https://www.nttb.nl'], RedirectType::Permanent, '2026-12-31'))->refresh()->ends_on)->toBeNull();
});
