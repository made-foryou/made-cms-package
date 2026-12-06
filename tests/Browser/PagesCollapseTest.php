<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

/**
 * Home, Over ons with Team (Jeugd under it) and Geschiedenis under it, Contact, and a number of pages at the top after
 * it. Jeugd and Geschiedenis ask for attention: they are published without a description.
 */
function collapsingSite(int $extra): void
{
    test()->home = Page::factory()->published()->withMeta(null, 'Welkom.')->withStrips([storedStrip()])->atPosition(0)->at('/')->create(['title' => 'Home', 'slug' => '']);
    test()->about = Page::factory()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    test()->team = Page::factory()->under(test()->about)->atPosition(0)->at('/over-ons/team')->create(['title' => 'Team', 'slug' => 'team']);
    test()->youth = Page::factory()->under(test()->team)->published()->withStrips([storedStrip()])->at('/over-ons/team/jeugd')->create(['title' => 'Jeugd', 'slug' => 'jeugd']);
    test()->history = Page::factory()->under(test()->about)->atPosition(1)->published()->withStrips([storedStrip()])->at('/over-ons/geschiedenis')->create(['title' => 'Geschiedenis', 'slug' => 'geschiedenis']);
    test()->contact = Page::factory()->atPosition(2)->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);

    foreach (range(1, $extra) as $number) {
        Page::factory()->atPosition(2 + $number)->at('/pagina-'.$number)->create(['title' => 'Pagina '.$number, 'slug' => 'pagina-'.$number]);
    }

    test()->actingAs(Editor::factory()->create(), 'made-cms');
}

/** The names of the rows that show, until the first page after Contact. */
function shownRows(): string
{
    return "[...document.querySelectorAll('[data-tree] > li.boomrij')].filter((row) => row.checkVisibility()).map((row) => row.querySelector('.boomrij-naam').textContent.trim()).filter((name) => ! name.startsWith('Pagina ')).join(',')";
}

function shownRowsAre(string $rows): string
{
    return waitUntil(shownRows().' === '.json_encode($rows, JSON_THROW_ON_ERROR));
}

/** The arrow of a page, as its state and label. */
function arrowOf(Page $page): string
{
    return "() => { const button = document.querySelector('[data-page=\"{$page->id}\"] [data-tree-toggle]'); return button.getAttribute('aria-expanded') + ' ' + button.getAttribute('aria-label'); }";
}

/** The words of a row that show, its name and address left out. */
function shownWordsOf(Page $page, string $selector): string
{
    return "() => [...document.querySelectorAll('[data-page=\"{$page->id}\"] {$selector}')].filter((part) => part.checkVisibility()).map((part) => part.textContent.trim()).join(',')";
}

describe('a site of twenty pages or more', function (): void {
    beforeEach(function (): void {
        collapsingSite(15);
    });

    it('starts with only the pages at the top and says what a collapsed page holds', function (): void {
        $screen = visit('/made-cms/pages')->resize(1280, 1600);

        expect($screen->script(shownRowsAre('Home,Over ons,Contact')))->toBeTrue()
            ->and($screen->script(arrowOf($this->about)))->toBe('false Pagina’s onder Over ons uitklappen')
            ->and($screen->script(shownWordsOf($this->about, ':is(.boomrij-eronder, .boomrij-aandacht-eronder)')))->toBe('3 pagina’s eronder,2 eronder vragen aandacht')
            ->and($screen->script(shownWordsOf($this->about, '.boomrij-pad')))->toBe('/over-ons')
            ->and($screen->script('() => document.querySelector("[data-tree-all]").checkVisibility() && document.querySelector("[data-tree-all]").textContent'))->toBe('Alles uitklappen');

        $screen->assertNoJavaScriptErrors();
    });

    it('opens and closes the pages under a page with its arrow, with the pointer and the keyboard', function (): void {
        $screen = visit('/made-cms/pages')->resize(1280, 1600);

        $screen->click('[data-page="'.$this->about->id.'"] [data-tree-toggle]');

        expect($screen->script(shownRowsAre('Home,Over ons,Team,Geschiedenis,Contact')))->toBeTrue()
            ->and($screen->script(arrowOf($this->about)))->toBe('true Pagina’s onder Over ons inklappen')
            ->and($screen->script(shownWordsOf($this->about, ':is(.boomrij-eronder, .boomrij-aandacht-eronder)')))->toBe('')
            ->and($screen->script(shownWordsOf($this->team, ':is(.boomrij-eronder, .boomrij-aandacht-eronder)')))->toBe('1 pagina eronder,1 eronder vraagt aandacht')
            ->and($screen->script(shownWordsOf($this->team, '.boomrij-pad')))->toBe('…/team')
            ->and($screen->script('() => document.querySelector("[data-tree-all]").textContent'))->toBe('Alles inklappen');

        $screen->keys('[data-page="'.$this->team->id.'"] [data-tree-toggle]', 'Enter');

        expect($screen->script(shownRowsAre('Home,Over ons,Team,Jeugd,Geschiedenis,Contact')))->toBeTrue();

        $screen->keys('[data-page="'.$this->about->id.'"] [data-tree-toggle]', ' ');

        expect($screen->script(shownRowsAre('Home,Over ons,Contact')))->toBeTrue()
            ->and($screen->script('() => document.activeElement.closest("[data-page]")?.dataset.page'))->toBe((string) $this->about->id);

        $screen->assertNoJavaScriptErrors();
    });

    it('expands and collapses everything at once', function (): void {
        $screen = visit('/made-cms/pages')->resize(1280, 1600);

        $screen->click('[data-tree-all]');

        expect($screen->script(shownRowsAre('Home,Over ons,Team,Jeugd,Geschiedenis,Contact')))->toBeTrue()
            ->and($screen->script('() => document.querySelector("[data-tree-all]").textContent'))->toBe('Alles inklappen');

        $screen->click('[data-tree-all]');

        expect($screen->script(shownRowsAre('Home,Over ons,Contact')))->toBeTrue()
            ->and($screen->script('() => document.querySelector("[data-tree-all]").textContent'))->toBe('Alles uitklappen');

        $screen->assertNoJavaScriptErrors();
    });

    it('stands as the editor left it after a reload', function (): void {
        $screen = visit('/made-cms/pages')->resize(1280, 1600);

        $screen->click('[data-page="'.$this->about->id.'"] [data-tree-toggle]');
        expect($screen->script(shownRowsAre('Home,Over ons,Team,Geschiedenis,Contact')))->toBeTrue();

        $screen->refresh();

        expect($screen->script(shownRowsAre('Home,Over ons,Team,Geschiedenis,Contact')))->toBeTrue()
            ->and($screen->script(arrowOf($this->team)))->toBe('false Pagina’s onder Team uitklappen');

        $screen->assertNoJavaScriptErrors();
    });

    it('hangs a page dragged under a collapsed page last under it, and opens that page', function (): void {
        $screen = visit('/made-cms/pages')->resize(1280, 1600);

        // Two levels to the right would be under Geschiedenis, which the collapsed page holds: it stays under Over ons.
        expect($screen->script(dragRow($this->contact->id, $this->about->id, 'below', levels: 2)))->toBe('Onder Over ons')
            ->and($screen->script(announced('Contact staat nu onder Over ons, op plek 3 van 3. Het adres is nu /over-ons/contact.')))->toBeTrue()
            ->and($screen->script(shownRowsAre('Home,Over ons,Team,Geschiedenis,Contact')))->toBeTrue()
            ->and($screen->script(arrowOf($this->about)))->toBe('true Pagina’s onder Over ons inklappen')
            ->and($this->contact->refresh()->parent_id)->toBe($this->about->id)
            ->and($this->contact->position)->toBe(2);

        $screen->assertNoJavaScriptErrors();
    });

    it('hangs a page under a collapsed page with its button: last under it, and opens that page', function (): void {
        $screen = visit('/made-cms/pages')->resize(1280, 1600);

        $screen->keys('[data-page="'.$this->contact->id.'"] [data-move-to="indent"]', 'Enter');

        expect($screen->script(announced('Contact staat nu onder Over ons, op plek 3 van 3. Het adres is nu /over-ons/contact.')))->toBeTrue()
            ->and($screen->script(shownRowsAre('Home,Over ons,Team,Geschiedenis,Contact')))->toBeTrue()
            ->and($screen->script('() => document.activeElement.closest("[data-page]")?.dataset.page + ":" + document.activeElement.dataset.moveTo'))->toBe($this->contact->id.':indent');

        $screen->assertNoJavaScriptErrors();
    });

    it('shows a found page in a flat list without arrows, and the tree as it was after the search', function (): void {
        $screen = visit('/made-cms/pages')->resize(1280, 1600);

        $screen->type('#made-cms-pagina-zoek', 'jeugd');
        $screen->keys('#made-cms-pagina-zoek', 'Enter');

        expect($screen->script(waitUntil("[...document.querySelectorAll('[data-list=\"found\"] > li.boomrij')].map((row) => row.querySelector('.boomrij-naam').textContent.trim()).join(',') === 'Jeugd'")))->toBeTrue()
            ->and($screen->script('() => document.querySelectorAll("[data-tree-toggle], [data-tree-all]").length'))->toBe(0)
            ->and($screen->script(shownWordsOf($this->youth, '.boomrij-pad')))->toBe('/over-ons/team/jeugd');

        $screen->clear('#made-cms-pagina-zoek');
        $screen->keys('#made-cms-pagina-zoek', 'Enter');

        expect($screen->script(shownRowsAre('Home,Over ons,Contact')))->toBeTrue();

        $screen->assertNoJavaScriptErrors();
    });

    it('opens the overview of a page from its name', function (): void {
        $screen = visit('/made-cms/pages')->resize(1280, 1600);

        $screen->click('[data-page="'.$this->about->id.'"] .boomrij-naam');

        expect($screen->script('() => window.location.pathname'))->toBe('/made-cms/pages/'.$this->about->id);
    });
});

it('starts a smaller site open, with its arrows to collapse', function (): void {
    collapsingSite(0);

    $screen = visit('/made-cms/pages')->resize(1280, 1600);

    expect($screen->script(shownRowsAre('Home,Over ons,Team,Jeugd,Geschiedenis,Contact')))->toBeTrue()
        ->and($screen->script(arrowOf($this->about)))->toBe('true Pagina’s onder Over ons inklappen')
        ->and($screen->script('() => document.querySelector("[data-tree-all]").textContent'))->toBe('Alles inklappen');

    $screen->click('[data-page="'.$this->team->id.'"] [data-tree-toggle]');

    expect($screen->script(shownRowsAre('Home,Over ons,Team,Geschiedenis,Contact')))->toBeTrue();

    $screen->assertNoJavaScriptErrors();
});
