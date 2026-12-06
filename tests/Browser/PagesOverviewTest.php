<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);

    $this->home = Page::factory()->published()->withMeta(null, 'Welkom.')->withStrips([storedStrip()])->atPosition(0)->at('/')->create(['title' => 'Home', 'slug' => '']);
    $this->about = Page::factory()->published()->withMeta(null, 'Wie we zijn.')->withStrips([storedStrip()])->withDraft([])->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    $this->team = Page::factory()->published()->withMeta(null, 'Onze teams.')->withStrips([storedStrip()])->atPosition(2)->at('/team')->create(['title' => 'Team', 'slug' => 'team']);
    $this->youth = Page::factory()->under($this->team)->at('/team/jeugd')->create(['title' => 'Jeugd', 'slug' => 'jeugd']);
    $this->contact = Page::factory()->published()->withMeta(null, 'Bel ons.')->withStrips([storedStrip()])->atPosition(3)->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/** Whether the rows of the tree of the main menu are these names. */
function rowsAre(string $rows): string
{
    return waitUntil("[...document.querySelectorAll('[data-tree][data-list=\"main\"] > li.boomrij')].map((row) => row.querySelector('.boomrij-naam').textContent.trim()).join(',') === ".json_encode($rows, JSON_THROW_ON_ERROR));
}

/** Whether the rows of the flat list of what a search or filter finds are these names. */
function foundAre(string $rows): string
{
    return waitUntil("[...document.querySelectorAll('[data-list=\"found\"] > li.boomrij')].map((row) => row.querySelector('.boomrij-naam').textContent.trim()).join(',') === ".json_encode($rows, JSON_THROW_ON_ERROR));
}

it('shows the pages of an option once the editor ticks it and presses Klaar', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1600);

    $screen->click('[data-filter-popover="status"] > summary');
    $screen->click('#made-cms-filter-status-draft');
    $screen->click('[data-filter-popover="status"] [data-filter-done]');

    expect($screen->script(foundAre('Jeugd')))->toBeTrue()
        ->and($screen->script('() => window.location.search'))->toBe('?q=&status%5B%5D=draft')
        ->and($screen->script('() => document.querySelector(\'[data-swap="filter-label-status"]\').textContent'))->toBe('Status: concept')
        ->and($screen->script('() => document.querySelectorAll("[data-tree], [data-swap=\'list\'] .greep").length'))->toBe(0);

    $screen->assertNoJavaScriptErrors();
});

it('searches with Enter in the field and keeps the text in it', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1600);

    $screen->type('#made-cms-pagina-zoek', 'jeugd');
    $screen->keys('#made-cms-pagina-zoek', 'Enter');

    expect($screen->script(foundAre('Jeugd')))->toBeTrue()
        ->and($screen->script('() => document.querySelector("#made-cms-pagina-zoek").value'))->toBe('jeugd');

    $screen->assertNoJavaScriptErrors();
});

it('says when nothing is found', function (): void {
    $screen = visit('/made-cms/pages?q=zwembad')->resize(1280, 1600);

    expect($screen->script(waitUntil("document.querySelector('[data-swap=\"list\"] .vondst-leeg')?.textContent.includes('Geen pagina’s met deze filters.') === true")))->toBeTrue();

    $screen->assertNoJavaScriptErrors();
});

it('moves pages again once it shows all of them', function (): void {
    $screen = visit('/made-cms/pages?filter=live')->resize(1280, 1600);

    expect($screen->script('() => document.querySelectorAll("[data-tree]").length'))->toBe(0);

    $screen->click('.filterstand [data-filter-link]:not(.filterchip)');

    expect($screen->script(rowsAre('Home,Over ons,Team,Jeugd,Contact')))->toBeTrue()
        ->and($screen->script('() => window.location.search'))->toBe('');

    $screen->keys('[data-page="'.$this->about->id.'"] [data-move-to="down"]', 'Enter');

    expect($screen->script(announcedOverview('Over ons staat nu op plek 3 van 4.')))->toBeTrue()
        ->and(Page::query()->roots()->inMenuOrder()->pluck('title')->all())->toBe(['Home', 'Team', 'Over ons', 'Contact']);

    $screen->assertNoJavaScriptErrors();
});

function announcedOverview(string $text): string
{
    return waitUntil("document.querySelector('[data-slot=\"tree-announce\"]').textContent === ".json_encode($text, JSON_THROW_ON_ERROR));
}
