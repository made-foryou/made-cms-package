<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    useCollections();

    $this->overview = newsOverview();
    $this->open = Page::factory()->article($this->overview)->published()->at('/nieuws/open-dag')->datedAt(now()->subDays(3))
        ->withMeta(null, 'Kom een balletje slaan.')->create(['title' => 'Open dag', 'slug' => 'open-dag']);
    $this->champion = Page::factory()->article($this->overview)->published()->at('/nieuws/kampioen')->datedAt(now()->subWeeks(2))
        ->withDraft([storedStrip('hero')])->create(['title' => 'Kampioen', 'slug' => 'kampioen']);
    $this->planned = Page::factory()->article($this->overview)->at('/nieuws/najaar')->scheduledAt(now()->addDays(4))
        ->withDraft([storedStrip('hero')])->create(['title' => 'Najaar', 'slug' => 'najaar']);
    $this->draft = Page::factory()->article($this->overview)->at('/nieuws/zomer')->create(['title' => 'Zomer', 'slug' => 'zomer']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/** Whether the one list of what the search finds holds these titles, in this order. */
function foundArticlesAre(string $titles): string
{
    return waitUntil("[...document.querySelectorAll('[data-list=\"news_found\"] > li.boomrij')].map((row) => row.querySelector('.boomrij-naam').textContent.trim()).join(',') === ".json_encode($titles, JSON_THROW_ON_ERROR));
}

/** Whether both groups show again. */
function newsGroupsShow(): string
{
    return waitUntil("document.querySelector('[data-block=\"news_upcoming\"]') !== null && document.querySelector('[data-block=\"news_live\"]') !== null");
}

it('shows the articles of a tick at once, and keeps the window open with the focus on the option', function (): void {
    $screen = visit('/made-cms/news')->resize(1280, 1400);

    $screen->click('[data-filter-popover="status"] > summary');
    $screen->click('#made-cms-filter-status-planned');

    expect($screen->script(foundArticlesAre('Najaar')))->toBeTrue()
        ->and($screen->script("() => document.querySelector('details[data-filter-popover=\"status\"]').open"))->toBeTrue()
        ->and($screen->script('() => document.activeElement.id'))->toBe('made-cms-filter-status-planned')
        ->and($screen->script('() => window.location.search'))->toBe('?status%5B%5D=planned')
        ->and($screen->script(waitUntil("document.querySelector('[data-slot=\"tree-announce\"]').textContent === '1 van 4 berichten'")))->toBeTrue();

    $screen->click('#made-cms-filter-status-live');

    expect($screen->script(foundArticlesAre('Najaar,Open dag,Kampioen')))->toBeTrue()
        ->and($screen->script('() => window.location.search'))->toBe('?status%5B%5D=live&status%5B%5D=planned');

    $screen->assertNoJavaScriptErrors();
});

it('shows the articles of a switch, takes it away with its chip and every choice with Wis filters', function (): void {
    $screen = visit('/made-cms/news')->resize(1280, 1400);

    $screen->click('label.filterschakel:has(input[name="changes"])');

    expect($screen->script(foundArticlesAre('Najaar,Kampioen')))->toBeTrue()
        ->and($screen->script('() => window.location.search'))->toBe('?changes=1');

    $screen->type('#made-cms-bericht-zoek', 'kamp');

    expect($screen->script(foundArticlesAre('Kampioen')))->toBeTrue();

    $screen->click('a.filterchip[aria-label="Filter Wijzigingen in concept weghalen"]');

    // The list holds only Kampioen before the answer too; the address changes only once the answer is shown.
    expect($screen->script(waitUntil("window.location.search === '?q=kamp'")))->toBeTrue()
        ->and($screen->script(foundArticlesAre('Kampioen')))->toBeTrue()
        ->and($screen->script('() => document.querySelector(\'input[name="changes"]\').checked'))->toBeFalse();

    $screen->click('.filterstand a.tekstlink[data-filter-link]');

    expect($screen->script(newsGroupsShow()))->toBeTrue()
        ->and($screen->script('() => window.location.search'))->toBe('')
        ->and($screen->script('() => document.querySelector("#made-cms-bericht-zoek").value'))->toBe('');

    $screen->assertNoJavaScriptErrors();
});

it('keeps a group closed after a reload, and the other open', function (): void {
    $screen = visit('/made-cms/news')->resize(1280, 1400);

    $screen->click('[data-block="news_live"] summary.menublok-kop');

    // The group is remembered on its toggle event, which the browser fires after the click: a reload before it loses it.
    expect($screen->script(waitUntil("! document.querySelector('[data-block=\"news_live\"] details').open")))->toBeTrue()
        ->and($screen->script(waitUntil("JSON.parse(localStorage.getItem('made-cms-pages-blocks') ?? '{}').news_live === false")))->toBeTrue();

    $screen->refresh();

    expect($screen->script(waitUntil("document.querySelector('[data-block=\"news_live\"] details').open === false")))->toBeTrue()
        ->and($screen->script("() => document.querySelector('[data-block=\"news_upcoming\"] details').open"))->toBeTrue();

    $screen->assertNoJavaScriptErrors();
});

it('shows the next round in place, with the focus on the first article that came in', function (): void {
    Page::factory()->count(51)->article($this->overview)->published()
        ->sequence(fn ($sequence): array => [
            'title' => 'Bericht '.($sequence->index + 1),
            'slug' => 'bericht-'.($sequence->index + 1),
            'dated_at' => CarbonImmutable::parse('2026-01-01')->addDays($sequence->index),
        ])
        ->create()
        ->each(fn (Page $page) => $page->route()->create(['path' => '/nieuws/'.$page->slug]));
    // Open dag and Kampioen are newest, so the first round ends at Bericht 4 and the next starts at Bericht 3.
    $first = Page::query()->where('title', 'Bericht 3')->firstOrFail();

    $screen = visit('/made-cms/news')->resize(1280, 1400);

    expect($screen->script("() => document.querySelectorAll('[data-list=\"news_live\"] > li').length"))->toBe(50);

    $screen->click('[data-block="news_live"] a[data-focus]');

    expect($screen->script(waitUntil("document.querySelectorAll('[data-list=\"news_live\"] > li').length === 53")))->toBeTrue()
        ->and($screen->script('() => window.location.search'))->toBe('?shown=100')
        ->and($screen->script('() => document.activeElement.id'))->toBe('made-cms-bericht-'.$first->id.'-titel')
        ->and($screen->script("() => document.querySelector('[data-block=\"news_live\"] a[data-focus]')"))->toBeNull();

    $screen->assertNoJavaScriptErrors();
});

it('fits a phone, the row of an article included', function (): void {
    $this->open->update(['title' => 'Een bericht met een heel lange titel die op een telefoon over twee regels moet lopen']);

    $screen = visit('/made-cms/news')->resize(390, 844);

    expect($screen->script('() => document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue()
        ->and($screen->script("() => { const row = document.getElementById('made-cms-bericht-".$this->open->id."'); const box = row.getBoundingClientRect(); return [...row.children].every((part) => { const own = part.getBoundingClientRect(); return own.left >= box.left - 1 && own.right <= box.right + 1; }); }"))->toBeTrue();

    $screen->assertNoJavaScriptErrors();
});
