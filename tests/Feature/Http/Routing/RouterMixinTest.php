<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Http\Middleware\ResolvePage;
use Made\CmsPackage\Tests\Fixtures\Http\ShowPage;

it('registers a get and head catch-all that looks up the page', function (): void {
    $route = servePages();

    expect($route->uri())->toBe('{path?}')
        ->and($route->methods())->toBe(['GET', 'HEAD'])
        ->and($route->wheres)->toBe(['path' => '.*'])
        ->and($route->gatherMiddleware())->toBe(['web', ResolvePage::class])
        ->and($route->getName())->toBeNull();
});

it('returns the route so the site can name it and add middleware', function (): void {
    servePages()->name('pagina')->middleware('throttle:60,1');

    expect(route('pagina', ['path' => 'over-ons/team'], false))->toBe('/over-ons/team')
        ->and(Route::getRoutes()->getByName('pagina')?->gatherMiddleware())->toContain('throttle:60,1');
});

it('serves the published home page', function (): void {
    Page::factory()->published()->at('/')->create(['title' => 'Home']);
    servePages();

    $this->get('/')->assertOk()->assertSeeText('Pagina: Home');
});

it('serves a published page at a nested path', function (): void {
    Page::factory()->published()->at('/over-ons/team')->create(['title' => 'Team']);
    servePages();

    $this->get('over-ons/team')->assertOk()->assertSeeText('Pagina: Team');
});

it('serves a page for a head request', function (): void {
    Page::factory()->published()->at('/over-ons')->create();
    servePages();

    $this->head('over-ons')->assertOk();
});

it('redirects a trailing slash to the address without it', function (): void {
    Page::factory()->published()->at('/over-ons')->create();
    servePages();

    requestAsTyped('/over-ons/')->assertStatus(301)->assertRedirect('/over-ons');
});

it('redirects uppercase letters to the lowercase address', function (): void {
    Page::factory()->published()->at('/over-ons')->create();
    servePages();

    $this->get('Over-Ons')->assertStatus(301)->assertRedirect('/over-ons');
});

it('answers 404 when no page lives at the path', function (): void {
    Page::factory()->published()->at('/over-ons')->create();
    servePages();

    $this->get('bestaat-niet')->assertNotFound();
});

it('answers 404 to a visitor for a draft page', function (): void {
    Page::factory()->at('/concept')->create();
    servePages();

    $this->get('concept')->assertNotFound();
});

it('serves a draft page to an editor in the edit mode', function (): void {
    Page::factory()->at('/concept')->create(['title' => 'Concept']);
    servePages();

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('concept?made-cms=edit')
        ->assertOk()
        ->assertSeeText('Pagina: Concept')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

it('lets a route of the site above the macro win', function (): void {
    Page::factory()->published()->at('/contact')->create();
    Route::get('contact', static fn (): string => 'Formulier van de site');
    servePages();

    $this->get('contact')->assertOk()->assertSeeText('Formulier van de site');
});

it('lets the macro shadow a route of the site below it', function (): void {
    servePages();
    Route::get('contact', static fn (): string => 'Formulier van de site');

    $this->get('contact')->assertNotFound();
});

it('takes over from a fallback route of the site for get requests', function (): void {
    Route::fallback(static fn (): string => 'Fallback van de site');
    servePages();

    $this->get('bestaat-niet')->assertNotFound();
});

it('answers 405 to a post to an address without a route of its own', function (): void {
    servePages();

    $this->post('bestaat-niet')->assertMethodNotAllowed();
});

it('serves pages under the prefix of the surrounding group', function (): void {
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);

    Route::middleware('web')->prefix('nl')->group(function (): void {
        Route::madeCms(static fn (Page $page): string => 'NL: '.$page->title);
    });

    $this->get('nl/over-ons')->assertOk()->assertSeeText('NL: Over ons');
    $this->get('nl/Over-Ons')->assertStatus(301)->assertRedirect('/nl/over-ons');
    requestAsTyped('/nl/over-ons/')->assertStatus(301)->assertRedirect('/nl/over-ons');
    $this->get('over-ons')->assertNotFound();
});

it('sends a visitor on to a page under the prefix of the surrounding group, and to an address as typed', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();
    Redirect::factory()->at('/over')->toPage($page)->create();
    Redirect::factory()->at('/nieuws-oud')->toUrl('/nieuws')->create();

    Route::middleware('web')->prefix('nl')->group(function (): void {
        Route::madeCms(static fn (Page $page): string => 'NL: '.$page->title);
    });

    $this->get('nl/over')->assertStatus(301)->assertRedirect('/nl/over-ons');
    $this->get('nl/nieuws-oud')->assertStatus(301)->assertRedirect('/nieuws');
});

it('calls an invokable responder class', function (): void {
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);
    servePages(ShowPage::class);

    $this->get('over-ons')->assertOk()->assertSeeText('Klasse: Over ons');
});

it('leaves the routes of the cms itself alone', function (): void {
    servePages();

    $this->getJson('made-cms/session')->assertOk();
});

it('serves pages from cached routes with a closure responder', function (): void {
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);
    servePages();

    cacheRoutes();

    $this->get('over-ons')->assertOk()->assertSeeText('Pagina: Over ons');
    $this->get('Over-Ons')->assertStatus(301)->assertRedirect('/over-ons');
    $this->get('bestaat-niet')->assertNotFound();
});

it('serves pages from cached routes with an invokable responder', function (): void {
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);
    servePages(ShowPage::class);

    cacheRoutes();

    $this->get('over-ons')->assertOk()->assertSeeText('Klasse: Over ons');
});

it('caches the macro used twice without a name clash', function (): void {
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);

    Route::middleware('web')->prefix('en')->group(function (): void {
        Route::madeCms(static fn (Page $page): string => 'EN: '.$page->title);
    });
    servePages();

    cacheRoutes();

    $this->get('en/over-ons')->assertOk()->assertSeeText('EN: Over ons');
    $this->get('en/Over-Ons')->assertStatus(301)->assertRedirect('/en/over-ons');
    $this->get('over-ons')->assertOk()->assertSeeText('Pagina: Over ons');
});

it('serves the edit mode from cached routes', function (): void {
    Page::factory()->at('/concept')->create(['title' => 'Concept']);
    servePages();

    cacheRoutes();

    $this->get('concept?made-cms=edit')->assertNotFound();
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('concept?made-cms=edit')
        ->assertOk()
        ->assertSeeText('Pagina: Concept');
});
