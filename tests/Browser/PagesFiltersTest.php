<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Tag;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);

    $this->home = Page::factory()->published()->withMeta(null, 'Welkom.')->withStrips([storedStrip()])->atPosition(0)->at('/')->create(['title' => 'Home', 'slug' => '']);
    $this->about = Page::factory()->published()->withMeta(null, 'Wie we zijn.')->withStrips([storedStrip()])->withDraft([])->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    $this->team = Page::factory()->published()->withMeta(null, 'Onze teams.')->withStrips([storedStrip()])->atPosition(2)->at('/team')->create(['title' => 'Team', 'slug' => 'team']);
    $this->youth = Page::factory()->under($this->team)->at('/team/jeugd')->withTags('Actie')->create(['title' => 'Jeugd', 'slug' => 'jeugd']);
    $this->contact = Page::factory()->published()->withMeta(null, 'Bel ons.')->withStrips([storedStrip()])->atPosition(3)->at('/contact')->withTags('Actie')->create(['title' => 'Contact', 'slug' => 'contact']);
    $this->actie = Tag::query()->named(TagName::fromString('Actie'))->firstOrFail();

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/** Whether the flat list of what the search finds holds these names, in this order. */
function foundRowsAre(string $rows): string
{
    return waitUntil("[...document.querySelectorAll('[data-list=\"found\"] > li.boomrij')].map((row) => row.querySelector('.boomrij-naam').textContent.trim()).join(',') === ".json_encode($rows, JSON_THROW_ON_ERROR));
}

/** Whether the tree of the main menu shows again. */
function treeShows(): string
{
    return waitUntil("document.querySelector('[data-tree][data-list=\"main\"]') !== null");
}

function filtersAnnounced(string $text): string
{
    return waitUntil("document.querySelector('[data-slot=\"tree-announce\"]').textContent === ".json_encode($text, JSON_THROW_ON_ERROR));
}

function openWindows(): string
{
    return "() => [...document.querySelectorAll('details[data-filter-popover][open], details[data-tag-picker][open]')].map((window) => window.dataset.filterPopover ?? 'row').join(',')";
}

it('shows the pages of a tick at once, and keeps the window open with the focus on the option', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1600);

    $screen->click('[data-filter-popover="status"] > summary');
    $screen->click('#made-cms-filter-status-draft');

    expect($screen->script(foundRowsAre('Jeugd')))->toBeTrue()
        ->and($screen->script(openWindows()))->toBe('status')
        ->and($screen->script('() => document.activeElement.id'))->toBe('made-cms-filter-status-draft')
        ->and($screen->script('() => document.querySelector(\'[data-swap="filter-label-status"]\').textContent'))->toBe('Status: concept')
        ->and($screen->script('() => window.location.search'))->toBe('?status%5B%5D=draft')
        ->and($screen->script(filtersAnnounced('1 van 5 pagina’s')))->toBeTrue();

    $screen->click('#made-cms-filter-status-live');

    expect($screen->script(foundRowsAre('Home,Over ons,Team,Jeugd,Contact')))->toBeTrue()
        ->and($screen->script(waitUntil('document.querySelector(\'[data-swap="filter-label-status"]\').textContent === "Status: 2 gekozen"')))->toBeTrue()
        ->and($screen->script('() => window.location.search'))->toBe('?status%5B%5D=live&status%5B%5D=draft')
        ->and($screen->script(openWindows()))->toBe('status');

    $screen->assertNoJavaScriptErrors();
});

it('closes a window with Klaar, Escape or a click beside it, without leaving the screen', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1600);

    $screen->click('[data-filter-popover="menu"] > summary');
    $screen->click('[data-filter-popover="menu"] [data-filter-done]');

    expect($screen->script(openWindows()))->toBe('')
        ->and($screen->script('() => document.activeElement.closest("[data-filter-popover]")?.dataset.filterPopover + ":" + document.activeElement.tagName'))->toBe('menu:SUMMARY')
        ->and($screen->script('() => window.location.search'))->toBe('');

    $screen->click('[data-filter-popover="status"] > summary');
    $screen->keys('#made-cms-filter-status-live', 'Escape');

    expect($screen->script(openWindows()))->toBe('')
        ->and($screen->script('() => document.activeElement.closest("[data-filter-popover]")?.dataset.filterPopover'))->toBe('status');

    $screen->click('[data-filter-popover="status"] > summary');
    $screen->click('#made-cms-titel');

    expect($screen->script(openWindows()))->toBe('');

    $screen->assertNoJavaScriptErrors();
});

it('opens one window at a time, of the search or of the tags of a row', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1600);

    $screen->click('[data-filter-popover="status"] > summary');
    $screen->click('[data-filter-popover="menu"] > summary');

    expect($screen->script(openWindows()))->toBe('menu');

    $screen->click('#made-cms-rij-main-'.$this->contact->id.' .tagplus');

    expect($screen->script(openWindows()))->toBe('row');

    $screen->click('[data-filter-popover="tags"] > summary');

    expect($screen->script(openWindows()))->toBe('tags');

    $screen->assertNoJavaScriptErrors();
});

it('shows the pages of a switch at once, with the focus on it', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1600);

    $screen->click('label.filterschakel:has(input[name="changes"])');

    expect($screen->script(foundRowsAre('Over ons,Jeugd')))->toBeTrue()
        ->and($screen->script('() => document.activeElement.name'))->toBe('changes')
        ->and($screen->script('() => window.location.search'))->toBe('?changes=1');

    $screen->assertNoJavaScriptErrors();
});

it('takes a choice away with its chip, and every choice with Wis filters', function (): void {
    $screen = visit('/made-cms/pages?status[]=draft&changes=1&q=e')->resize(1280, 1600);

    $screen->click('a.filterchip[aria-label="Filter Concept weghalen"]');

    expect($screen->script(foundRowsAre('Over ons,Jeugd')))->toBeTrue()
        ->and($screen->script('() => window.location.search'))->toBe('?q=e&changes=1')
        ->and($screen->script('() => document.querySelector("#made-cms-filter-status-draft").checked'))->toBeFalse()
        ->and($screen->script('() => document.activeElement.id'))->toBe('made-cms-pagina-zoek');

    $screen->click('.filterstand a.tekstlink[data-filter-link]');

    expect($screen->script(treeShows()))->toBeTrue()
        ->and($screen->script('() => window.location.search'))->toBe('')
        ->and($screen->script('() => document.querySelector("#made-cms-pagina-zoek").value'))->toBe('')
        ->and($screen->script('() => document.querySelector(\'input[name="changes"]\').checked'))->toBeFalse()
        ->and($screen->script(filtersAnnounced('Alle 5 pagina’s')))->toBeTrue();

    $screen->assertNoJavaScriptErrors();
});

it('filters on a tag of a row, and takes it away again from that tag', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1600);
    $tag = 'made-cms-rij-main-'.$this->contact->id.'-tag-'.$this->actie->id;

    $screen->click('#'.$tag);

    expect($screen->script(foundRowsAre('Jeugd,Contact')))->toBeTrue()
        ->and($screen->script('() => window.location.search'))->toBe('?tags%5B%5D='.$this->actie->id)
        ->and($screen->script('() => document.activeElement.id'))->toBe($tag)
        ->and($screen->script('() => document.activeElement.classList.contains("aan")'))->toBeTrue()
        ->and($screen->script('() => document.querySelector(\'[data-swap="filter-label-tags"]\').textContent'))->toBe('Tags: Actie');

    $screen->click('#'.$tag);

    expect($screen->script(treeShows()))->toBeTrue()
        ->and($screen->script('() => window.location.search'))->toBe('')
        ->and($screen->script('() => document.activeElement.id'))->toBe($tag);

    $screen->assertNoJavaScriptErrors();
});

it('searches while the editor types, keeps the text and the focus, and says when it finds nothing', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1600);

    $screen->type('#made-cms-pagina-zoek', 'jeugd');

    expect($screen->script(foundRowsAre('Jeugd')))->toBeTrue()
        ->and($screen->script('() => document.activeElement.id'))->toBe('made-cms-pagina-zoek')
        ->and($screen->script('() => document.querySelector("#made-cms-pagina-zoek").value'))->toBe('jeugd')
        ->and($screen->script('() => window.location.search'))->toBe('?q=jeugd');

    $screen->type('#made-cms-pagina-zoek', 'zwembad');

    expect($screen->script(waitUntil("document.querySelector('.vondst-leeg')?.textContent.includes('Geen pagina’s met deze filters.') === true")))->toBeTrue()
        ->and($screen->script('() => document.querySelector(\'a.filterchip\').textContent'))->toBe('“zwembad”×');

    $screen->assertNoJavaScriptErrors();
});

it('hangs a window over the width of a phone', function (): void {
    $screen = visit('/made-cms/pages')->resize(390, 844);

    $screen->click('[data-filter-popover="tags"] > summary');

    $box = $screen->script('() => { const box = document.querySelector(\'[data-filter-popover="tags"] .filterkeuze-paneel\').getBoundingClientRect(); return [Math.round(box.left), Math.round(box.right)]; }');

    expect($box[0])->toBeGreaterThanOrEqual(0)
        ->and($box[1])->toBeLessThanOrEqual(390);

    $screen->assertNoJavaScriptErrors();
});
