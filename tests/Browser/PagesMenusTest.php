<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);

    $this->home = Page::factory()->published()->atPosition(0)->at('/')->create(['title' => 'Home', 'slug' => '']);
    $this->about = Page::factory()->published()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    $this->contact = Page::factory()->published()->atPosition(2)->inOtherMenu('footer', 0)->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);
    $this->join = Page::factory()->published()->atPosition(3)->inMenu(false)->inOtherMenu('footer', 1)->at('/lid-worden')->create(['title' => 'Lid worden', 'slug' => 'lid-worden']);
    $this->privacy = Page::factory()->published()->atPosition(4)->inMenu(false)->inOtherMenu('footer', 2)->at('/privacy')->create(['title' => 'Privacy', 'slug' => 'privacy']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/** The names in the list of a menu in the browser. */
function menuRows(string $list): string
{
    return "[...document.querySelectorAll('[data-list=\"{$list}\"] > li.boomrij')].map((row) => row.querySelector('.boomrij-naam').textContent.trim()).join(',')";
}

/** @return list<string> */
function storedMenu(string $menu): array
{
    return MenuItem::query()->inMenu($menu)->inMenuOrder()->with('page')->get()->map(fn (MenuItem $item): string => (string) $item->page?->title)->all();
}

it('moves a page in another menu with its button and keeps the focus on that button', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1800);

    $screen->keys('[data-list="footer"] [data-page="'.$this->contact->id.'"] [data-move-to="down"]', 'Enter');

    expect($screen->script(announced('Contact staat nu op plek 2 van 3 in Footermenu.')))->toBeTrue()
        ->and($screen->script('() => '.menuRows('footer')))->toBe('Lid worden,Contact,Privacy')
        ->and($screen->script('() => document.activeElement.closest("[data-list]")?.dataset.list + ":" + document.activeElement.closest("[data-page]")?.dataset.page + ":" + document.activeElement.dataset.moveTo'))
        ->toBe('footer:'.$this->contact->id.':down')
        ->and(storedMenu('footer'))->toBe(['Lid worden', 'Contact', 'Privacy'])
        ->and(Page::query()->roots()->inMenuOrder()->pluck('title')->all())->toBe(['Home', 'Over ons', 'Contact', 'Lid worden', 'Privacy']);

    $screen->assertNoJavaScriptErrors();
});

it('drags a page in another menu within that menu, on a line without a label', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1800);

    expect($screen->script(dragRow($this->privacy->id, $this->contact->id, 'above', levels: 2, list: 'footer')))->toBe('')
        ->and($screen->script(announced('Privacy staat nu op plek 1 van 3 in Footermenu.')))->toBeTrue()
        ->and($screen->script('() => '.menuRows('footer')))->toBe('Privacy,Contact,Lid worden')
        ->and(storedMenu('footer'))->toBe(['Privacy', 'Contact', 'Lid worden'])
        ->and($this->privacy->refresh()->parent_id)->toBeNull();

    $screen->assertNoJavaScriptErrors();
});

it('says why the first page of another menu does not go up', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1800);

    expect($screen->script(waitUntil("document.querySelector('[data-list=\"footer\"] [data-move-to][aria-disabled]') !== null")))->toBeTrue()
        ->and($screen->script('() => document.querySelector(\'[data-list="footer"] [data-page="'.$this->contact->id.'"] [data-move-to="up"]\').getAttribute("aria-label")'))
        ->toBe('Contact een plek omhoog. Hij staat al als eerste.')
        ->and($screen->script('() => document.querySelector(\'[data-list="footer"] [data-page="'.$this->contact->id.'"] [data-move-to="down"]\').getAttribute("aria-disabled")'))
        ->toBe('false');
});

it('keeps a block closed after a reload', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1800);

    $screen->click('#made-cms-blok-footer .menublok-kop');

    // The block is remembered on its toggle event, which the browser fires after the click: a reload before it loses it.
    expect($screen->script(waitUntil("! document.querySelector('#made-cms-blok-footer details').open")))->toBeTrue()
        ->and($screen->script('() => document.querySelector(\'[data-list="footer"]\').checkVisibility()'))->toBeFalse()
        ->and($screen->script(waitUntil("JSON.parse(localStorage.getItem('made-cms-pages-blocks') ?? '{}').footer === false")))->toBeTrue();

    $screen->refresh();

    expect($screen->script(waitUntil("! document.querySelector('#made-cms-blok-footer details').open")))->toBeTrue()
        ->and($screen->script('() => document.querySelector("#made-cms-blok-main details").open'))->toBeTrue()
        ->and($screen->script('() => JSON.parse(localStorage.getItem("made-cms-pages-blocks")).footer'))->toBeFalse();

    $screen->click('#made-cms-blok-footer .menublok-kop');

    expect($screen->script(waitUntil("document.querySelector('[data-list=\"footer\"]').checkVisibility()")))->toBeTrue();
});

it('adds a page from the list of another menu and takes it out again', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1800);

    $screen->click('#made-cms-blok-top-bar .menublok-toevoegen summary')
        ->select('#made-cms-menu-pagina-top-bar', (string) $this->about->id)
        ->click('#made-cms-blok-top-bar .menublok-formulier button[type="submit"]')
        ->assertSeeIn('#made-cms-blok-top-bar', 'Over ons staat nu als laatste in Topbalk.');

    expect($screen->script('() => '.menuRows('top-bar')))->toBe('Over ons')
        ->and(storedMenu('top-bar'))->toBe(['Over ons']);

    $screen->click('#made-cms-blok-top-bar [data-page="'.$this->about->id.'"] .boomrij-uit button')
        ->assertSeeIn('#made-cms-blok-top-bar', 'Over ons staat niet meer in Topbalk.')
        ->assertSeeIn('#made-cms-blok-top-bar', 'Er staat nog geen pagina in Topbalk.');

    expect(storedMenu('top-bar'))->toBe([]);

    $screen->assertNoJavaScriptErrors();
});

it('still moves a page in the tree of the main menu', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1800);

    expect($screen->script(dragRow($this->contact->id, $this->about->id, 'above')))->toBe('Bovenaan')
        ->and($screen->script(announced('Contact staat nu op plek 2 van 5.')))->toBeTrue()
        ->and(Page::query()->roots()->inMenuOrder()->pluck('title')->all())->toBe(['Home', 'Contact', 'Over ons', 'Lid worden', 'Privacy'])
        ->and(storedMenu('footer'))->toBe(['Contact', 'Lid worden', 'Privacy']);
});
