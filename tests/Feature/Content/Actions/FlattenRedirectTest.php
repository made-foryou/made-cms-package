<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Content\Actions\FlattenRedirect;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Events\RedirectUpdated;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    app()->instance(SitePrefixes::class, new SitePrefixes(['']));
});

it('points the first redirect of a chain straight at its end and leaves the second', function (): void {
    Event::fake([RedirectUpdated::class]);
    $page = Page::factory()->published()->at('/lid-worden')->create();
    $second = Redirect::factory()->at('/lid-worden-oud')->toPage($page)->create();
    $first = Redirect::factory()->at('/inschrijven')->toUrl('/lid-worden-oud')->create();

    expect(FlattenRedirect::run($first)->link_id)->toBe($second->link_id)
        ->and($second->refresh()->link?->page_id)->toBe($page->id);

    Event::assertDispatchedTimes(RedirectUpdated::class, 1);
});

it('leaves a redirect that is no chain as it is', function (): void {
    Event::fake([RedirectUpdated::class]);
    $redirect = Redirect::factory()->at('/nttb')->toUrl('https://www.nttb.nl')->create();

    expect(FlattenRedirect::run($redirect)->link_id)->toBe($redirect->link_id);

    Event::assertNotDispatched(RedirectUpdated::class);
});

it('refuses a chain that loops', function (): void {
    $redirect = Redirect::factory()->at('/a')->toUrl('/b')->create();
    Redirect::factory()->at('/b')->toUrl('/a')->create();

    expect(fn (): Redirect => FlattenRedirect::run($redirect))->toThrow(RedirectRefused::class, 'Dit maakt een lus.');
});
