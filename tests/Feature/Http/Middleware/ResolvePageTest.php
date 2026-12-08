<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Middleware\ValidatePathEncoding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\RenderStrips;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Http\Middleware\ResolvePage;

beforeEach(function (): void {
    useStripTypes();

    Route::middleware(['web', ResolvePage::class])->group(function (): void {
        Route::get('kop/{path?}', fn (Page $page): string => 'Kop: '.RenderStrips::run($page)->strips[0]->kop)->where('path', '.*');
        Route::get('eigen-frame/{path?}', fn (Page $page) => response('Pagina: '.$page->title)->header('X-Frame-Options', 'DENY'))->where('path', '.*');
        Route::get('anders/{path?}', fn (Page $whatever): string => 'Anders: '.$whatever->title)->where('path', '.*');
        Route::match(['GET', 'POST'], 'verzoek/{path?}', fn (Request $request, Page $page): string => $request->method().' '.$page->title)->where('path', '.*');
        Route::get('{path?}', fn (Page $page): string => 'Pagina: '.$page->title)->where('path', '.*');
    });
});

it('hands the published page at the path to the route', function (): void {
    Page::factory()->published()->at('/over-ons/team')->create(['title' => 'Team']);

    $this->get('over-ons/team')->assertOk()->assertSeeText('Pagina: Team');
});

it('hands the home page to the route when the path is empty', function (): void {
    Page::factory()->published()->at('/')->create(['title' => 'Home']);

    $this->get('/')->assertOk()->assertSeeText('Pagina: Home');
});

it('answers 404 when no page lives at the path', function (): void {
    Page::factory()->published()->at('/over-ons')->create();

    $this->get('bestaat-niet')->assertNotFound();
});

it('answers 404 for a draft page', function (): void {
    Page::factory()->at('/concept')->create();

    $this->get('concept')->assertNotFound();
});

it('hands the page over whatever the parameter of the route is called', function (): void {
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);

    $this->get('anders/over-ons')->assertOk()->assertSeeText('Anders: Over ons');
});

it('resolves other dependencies of the route next to the page', function (): void {
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);

    $this->get('verzoek/over-ons')->assertOk()->assertSeeText('GET Over ons');
});

it('hands a draft page to the route in the edit mode for an editor who opens the pages screen', function (): void {
    Page::factory()->at('/concept')->create(['title' => 'Concept']);

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('concept?made-cms=edit')
        ->assertOk()
        ->assertSeeText('Pagina: Concept');
});

it('renders the draft strips of a published page in the edit mode', function (): void {
    Page::factory()->published()->at('/over-ons')
        ->withStrips([storedStrip('hero', ['kop' => 'Live'], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Concept'], id: 'a')])
        ->create();

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('kop/over-ons?made-cms=edit')
        ->assertOk()
        ->assertSeeText('Kop: Concept');
});

it('ignores the edit parameter for a visitor', function (): void {
    Page::factory()->at('/concept')->create();
    Page::factory()->published()->at('/over-ons')
        ->withStrips([storedStrip('hero', ['kop' => 'Live'], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Concept'], id: 'a')])
        ->create();

    $this->get('concept?made-cms=edit')->assertNotFound();
    $this->get('kop/over-ons?made-cms=edit')->assertOk()->assertSeeText('Kop: Live');
});

it('ignores any other value of the parameter', function (): void {
    Page::factory()->at('/concept')->create();

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('concept?made-cms=anders')
        ->assertNotFound();
});

it('shows the working copy in the preview for an editor who opens the pages screen', function (): void {
    Page::factory()->at('/concept')->create(['title' => 'Concept']);
    Page::factory()->published()->at('/over-ons')
        ->withStrips([storedStrip('hero', ['kop' => 'Live'], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Concept'], id: 'a')])
        ->create();

    $this->actingAs(Editor::factory()->create(), 'made-cms');

    $this->get('concept?made-cms=preview')->assertOk()->assertSeeText('Pagina: Concept');
    $this->get('kop/over-ons?made-cms=preview')
        ->assertOk()
        ->assertSeeText('Kop: Concept')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('ignores the preview parameter for a visitor', function (): void {
    Page::factory()->at('/concept')->create();
    Page::factory()->published()->at('/over-ons')
        ->withStrips([storedStrip('hero', ['kop' => 'Live'], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Concept'], id: 'a')])
        ->create();

    $this->get('concept?made-cms=preview')->assertNotFound();
    $this->get('kop/over-ons?made-cms=preview')->assertOk()->assertSeeText('Kop: Live');
});

it('answers 404 in the edit mode for an address without a page', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('bestaat-niet?made-cms=edit')
        ->assertNotFound();
});

it('answers 404 without looking up a page for an address with a control character or that is no UTF-8', function (string $path, bool $editing): void {
    Page::factory()->published()->at('/overons')->create();

    if ($editing) {
        $this->actingAs(Editor::factory()->create(), 'made-cms');
    }

    // Laravel answers a path that is no UTF-8 with 400 before any route (since 12.x); without it the page refuses it itself.
    $this->withoutMiddleware(ValidatePathEncoding::class);

    $lookups = [];
    DB::listen(static function (QueryExecuted $query) use (&$lookups): void {
        if (str_contains($query->sql, 'cms_pages') || str_contains($query->sql, 'cms_routes')) {
            $lookups[] = $query->sql;
        }
    });

    $this->get($path.($editing ? '?made-cms=edit' : ''))->assertNotFound();

    expect($lookups)->toBe([]);
})->with([
    'nul byte' => 'over%00ons',
    'tab' => 'over%09ons',
    'no utf-8' => 'over%FFons',
])->with([
    'visitor' => false,
    'editor in the edit mode' => true,
]);

it('sends the edit mode with no-store, sameorigin and noindex headers', function (): void {
    Page::factory()->at('/concept')->create();

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('concept?made-cms=edit')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeaderMissing('ETag');

    expect($response->headers->getCacheControlDirective('no-store'))->toBeTrue()
        ->and($response->headers->getCacheControlDirective('private'))->toBeTrue()
        ->and($response->headers->hasCacheControlDirective('public'))->toBeFalse();
});

it('replaces a frame option the response of the site set', function (): void {
    Page::factory()->published()->at('/over-ons')->create();

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('eigen-frame/over-ons?made-cms=edit')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

it('leaves the headers of a visitor alone', function (): void {
    Page::factory()->published()->at('/over-ons')->create();

    $this->get('eigen-frame/over-ons?made-cms=edit')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeaderMissing('X-Robots-Tag');
});

it('leaves the edit mode behind once the response is sent', function (): void {
    Page::factory()->published()->at('/over-ons')
        ->withStrips([storedStrip('hero', ['kop' => 'Live'], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Concept'], id: 'a')])
        ->create();
    $this->actingAs(Editor::factory()->create(), 'made-cms');

    $this->get('kop/over-ons?made-cms=edit')->assertSeeText('Kop: Concept');
    $this->get('kop/over-ons')->assertSeeText('Kop: Live');
});

it('redirects permanently to the lowercase address', function (): void {
    Page::factory()->published()->at('/over-ons')->create();

    $this->get('Over-Ons')->assertStatus(301)->assertRedirect('/over-ons');
});

it('redirects permanently to the address without a trailing slash', function (): void {
    Page::factory()->published()->at('/over-ons')->create();

    requestAsTyped('/over-ons/')->assertStatus(301)->assertRedirect('/over-ons');
});

it('redirects permanently to the address with single slashes', function (): void {
    Page::factory()->published()->at('/over-ons/team')->create();

    requestAsTyped('//over-ons//team')->assertStatus(301)->assertRedirect('/over-ons/team');
});

it('redirects to the home page without extra slashes', function (): void {
    Page::factory()->published()->at('/')->create();

    requestAsTyped('//')->assertStatus(301)->assertRedirect('/');
});

it('keeps the query string when it redirects', function (): void {
    Page::factory()->published()->at('/over-ons')->create();

    $this->get('Over-Ons?b=2&a=1')->assertStatus(301)->assertRedirect('/over-ons?a=1&b=2');
});

it('redirects a head request', function (): void {
    Page::factory()->published()->at('/over-ons')->create();

    $this->head('Over-Ons')->assertStatus(301)->assertRedirect('/over-ons');
});

it('keeps the fixed segments of the route when it redirects', function (): void {
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);

    $this->get('anders/Over-Ons')->assertStatus(301)->assertRedirect('/anders/over-ons');
});

it('does not redirect the canonical address', function (): void {
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);

    $this->get('over-ons?b=2&a=1')->assertOk()->assertSeeText('Pagina: Over ons');
});

it('answers 404 and no redirect when no page lives at the address', function (): void {
    requestAsTyped('/Bestaat-Niet/')->assertNotFound();
});

it('does not redirect a post', function (): void {
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);

    $this->post('verzoek/Over-Ons')->assertOk()->assertSeeText('POST Over ons');
});

it('compares the address decoded, so an encoded address is canonical too', function (): void {
    Page::factory()->published()->at('/café')->create(['title' => 'Café']);

    $this->get('caf%C3%A9')->assertOk()->assertSeeText('Pagina: Café');
    $this->get('CAF%C3%89')->assertStatus(301)->assertRedirect('/caf%C3%A9');
});

it('redirects in the edit mode and keeps the parameter', function (): void {
    Page::factory()->at('/concept')->create();

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('Concept?made-cms=edit')
        ->assertStatus(301)
        ->assertRedirect('/concept?made-cms=edit');
});

it('answers 404 and no redirect to a visitor at another form of the address of a draft', function (): void {
    Page::factory()->at('/concept')->create();

    $this->get('Concept?made-cms=edit')->assertNotFound();
});

it('leaves the edit mode behind after a redirect', function (): void {
    Page::factory()->published()->at('/over-ons')
        ->withStrips([storedStrip('hero', ['kop' => 'Live'], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Concept'], id: 'a')])
        ->create();
    $this->actingAs(Editor::factory()->create(), 'made-cms');

    $this->get('kop/Over-Ons?made-cms=edit')->assertStatus(301);
    $this->get('kop/over-ons')->assertSeeText('Kop: Live');
});

it('sends a visitor on from the address of a redirect to its page, for good', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();
    Redirect::factory()->at('/over')->toPage($page)->create();

    $this->get('over')->assertStatus(301)->assertRedirect('/over-ons')->assertHeader('Cache-Control', 'no-cache, private');
});

it('sends a visitor on for a while to an address as typed', function (): void {
    Redirect::factory()->at('/nttb')->toUrl('https://www.nttb.nl/competitie')->temporary('2026-12-31')->create();
    $this->travelTo(CarbonImmutable::parse('2026-12-31 23:00:00'));

    $this->get('nttb')->assertStatus(302)->assertRedirect('https://www.nttb.nl/competitie');
});

it('sends a visitor to the page through the route they came in by', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();
    Redirect::factory()->at('/over')->toPage($page)->create();

    $this->get('anders/over')->assertStatus(301)->assertRedirect('/anders/over-ons');
});

it('takes the query string of the visitor along, where the destination holds none of its keys', function (string $to, string $visit, string $location): void {
    Redirect::factory()->at('/oud')->toUrl($to)->create();

    $this->get($visit)->assertRedirect($location);
})->with([
    'no query' => ['https://www.nttb.nl/a', 'oud', 'https://www.nttb.nl/a'],
    'the query of the visitor' => ['https://www.nttb.nl/a', 'oud?x=1&y=2', 'https://www.nttb.nl/a?x=1&y=2'],
    'a query of its own' => ['https://www.nttb.nl/a?bron=poster', 'oud?bron=mail&x=1', 'https://www.nttb.nl/a?bron=poster&x=1'],
    'an anchor' => ['https://www.nttb.nl/a#uitslagen', 'oud?x=1', 'https://www.nttb.nl/a?x=1#uitslagen'],
    'a path of the site' => ['/nieuws?jaar=2026', 'oud?x=1', '/nieuws?jaar=2026&x=1'],
]);

it('sends a head request on, and leaves a post alone', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();
    Redirect::factory()->at('/over')->toPage($page)->create();

    $this->head('over')->assertStatus(301)->assertRedirect('/over-ons');
    $this->post('verzoek/over')->assertNotFound();
});

it('sends another form of the address on in one step', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();
    Redirect::factory()->at('/over')->toPage($page)->create();

    requestAsTyped('/Over/')->assertStatus(301)->assertRedirect('/over-ons');
});

it('answers 404 for a redirect past its last day or whose page a visitor cannot open', function (Closure $redirect): void {
    $redirect();
    $this->travelTo(CarbonImmutable::parse('2026-09-01 00:00:00'));

    $this->get('oud')->assertNotFound();
})->with([
    'past its last day' => [fn () => Redirect::factory()->at('/oud')->toUrl('https://www.nttb.nl')->temporary('2026-08-31')->create()],
    'a draft' => [fn () => Redirect::factory()->at('/oud')->toPage(Page::factory()->at('/concept')->create())->create()],
    'a page in the bin' => [function (): void {
        $page = Page::factory()->published()->at('/weg')->create();
        Redirect::factory()->at('/oud')->toPage($page)->create();
        $page->delete();
    }],
    'a page gone for good' => [function (): void {
        $page = Page::factory()->published()->at('/weg')->create();
        Redirect::factory()->at('/oud')->toPage($page)->create();
        $page->forceDelete();
    }],
]);

it('answers 404 instead of sending a visitor back to the address they asked for', function (): void {
    Redirect::factory()->at('/oud')->toUrl('/Oud?x=1')->create();

    $this->get('oud')->assertNotFound();
});

it('sends an editor on in the edit mode, with the parameter only to an address of the site', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();
    Redirect::factory()->at('/over')->toPage($page)->create();
    Redirect::factory()->at('/nttb')->toUrl('https://www.nttb.nl')->create();
    $this->actingAs(Editor::factory()->create(), 'made-cms');

    $this->get('over?made-cms=edit')->assertStatus(301)->assertRedirect('/over-ons?made-cms=edit')->assertHeader('Cache-Control', 'no-store, private');
    $this->get('nttb?made-cms=preview&x=1')->assertRedirect('https://www.nttb.nl?x=1');
});

describe('an article of a collection', function (): void {
    it('opens at its address under its overview page once published, and a draft stays 404', function (): void {
        $overview = newsOverview();
        Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create(['title' => 'Open dag']);
        Page::factory()->article($overview)->at('/nieuws/concept')->create(['title' => 'Concept']);

        $this->get('nieuws/open-dag')->assertOk()->assertSeeText('Pagina: Open dag');
        $this->get('nieuws/concept')->assertNotFound();
    });

    it('opens in the edit mode for an editor who opens the news screen', function (): void {
        Page::factory()->article(newsOverview())->at('/nieuws/concept')->create(['title' => 'Concept']);

        $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms')
            ->get('nieuws/concept?made-cms=edit')
            ->assertOk()
            ->assertSeeText('Pagina: Concept')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    });

    it('answers an editor who opens the pages but not the news as a visitor', function (): void {
        $overview = newsOverview();
        Page::factory()->article($overview)->at('/nieuws/concept')->create();
        Page::factory()->article($overview)->published()->at('/nieuws/open-dag')
            ->withStrips([storedStrip('hero', ['kop' => 'Live'], id: 'a')])
            ->withDraft([storedStrip('hero', ['kop' => 'Concept'], id: 'a')])
            ->create();
        $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');

        $this->get('nieuws/concept?made-cms=edit')->assertNotFound();
        $this->get('kop/nieuws/open-dag?made-cms=edit')
            ->assertOk()
            ->assertSeeText('Kop: Live')
            ->assertHeaderMissing('X-Robots-Tag');
        $this->get('nieuws?made-cms=edit')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    });
});
