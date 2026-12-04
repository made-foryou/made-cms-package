<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useWorkbenchSite();

    // The hero is at its default level (H2), so the page has no H1; the title of the card is at H4, right after an H2.
    // The layout of the workbench adds a fixed H2 in its footer.
    $this->page = Page::factory()->published()->at('/')->withStrips([
        storedStrip('hero', ['kop' => 'Welkom bij de club'], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen', 'kaarten' => [
            ['id' => '7e3a4b5c-6d7e-4f8a-8b9c-1d2e3f4a5b6c', 'titel' => ['text' => 'Trainen', 'tag' => 'h4'], 'tekst' => 'Elke dinsdag'],
        ]], id: 'cards'),
    ])->create(['title' => 'Home']);
});

/**
 * The edit shell of the page with the tab Koppen open, once the overview lists the given number of headings.
 */
function openHeadings(Page $page, int $headings): mixed
{
    $shell = visit('/made-cms/pages/'.$page->id.'/edit');

    expect($shell->script(waitUntil(siteInFrame()."?.querySelector('made-cms-outlines')?.shadowRoot?.querySelectorAll('.omlijning').length === 2")))->toBeTrue();

    $shell->click('[data-slot="head-tab-headings"]');

    expect($shell->script(waitUntil("document.querySelectorAll('[data-slot=\"headings-list\"] li').length === {$headings}")))->toBeTrue();

    return $shell;
}

/**
 * A script that lists the headings of the overview: level, text and source, the indentation, and whether it opens.
 */
function headingRows(): string
{
    return <<<'JS'
        () => [...document.querySelectorAll('[data-slot="headings-list"] li')].map((item) => [
            item.querySelector('[data-slot="headings-level"]').textContent,
            item.querySelector('[data-slot="headings-text"]').textContent,
            item.querySelector('[data-slot="headings-source"]').textContent,
            item.dataset.level,
            item.querySelector('button') ? 'opens' : 'fixed',
        ].join(' | '))
        JS;
}

/**
 * A JavaScript expression for the titles of the signals above the list.
 */
function headingSignals(): string
{
    return "[...document.querySelectorAll('[data-slot=\"headings-signals\"] .kopsignaal-titel')].map((title) => title.textContent)";
}

it('shows the SEO specialist the headings of the page, signals included, and follows a level chosen from a signal', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    $shell = openHeadings($this->page, 4);

    $shell->assertAttribute('[data-slot="head-tab-headings"]', 'aria-selected', 'true')
        ->assertSeeIn('[data-slot="head-eyebrow"]', 'Koppen')
        ->assertSeeIn('[data-slot="head-sub"]', '4 koppen · het niveau zegt Google wat belangrijk is')
        ->assertMissing('[data-slot="structure-list"]');

    expect($shell->script(headingRows()))->toBe([
        'H2 | Welkom bij de club | Hero | 2 | opens',
        'H2 | Wat we doen | Kaarten | 2 | opens',
        'H4 | Trainen | Kaarten › Kaarten | 4 | opens',
        'H2 | Contact | vast in de site | 2 | fixed',
    ])->and($shell->script(waitUntil(headingSignals().".join() === 'Geen H1 op deze pagina,Na H2 komt meteen H4: H3 overgeslagen'")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="headings-signals"] .kopsignaal:nth-child(1)', 'Google ziet dan geen hoofdonderwerp.')
        ->assertMissing('[data-slot="headings-fine"]');

    // "Open de eerste kop" opens the heading of the hero; the SEO specialist makes it the H1.
    $shell->click('[data-slot="headings-signals"] .kopsignaal:nth-child(1) [data-slot="headings-signal-action"]');

    expect($shell->script(waitUntil("document.activeElement?.closest('[data-path=\"kop\"]') && document.querySelector('[data-slot=\"structure-crumb\"]').textContent === 'Hero'")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="structure-back"]', 'Koppen');
    $shell->script(markFrame());
    $shell->click('[data-path="kop"] [data-slot="level"]')
        ->click('[data-path="kop"] [role="option"]:nth-child(1)');

    expect($shell->script(waitUntil(frameReloaded().' && '.siteInFrame()."?.querySelector('[data-cms-strip=\"hero\"] h1')?.textContent === 'Welkom bij de club'")))->toBeTrue();

    $shell->click('[data-slot="structure-back"]');

    expect($shell->script(waitUntil(headingSignals().".join() === 'Na H2 komt meteen H4: H3 overgeslagen'")))->toBeTrue()
        ->and($shell->script(headingRows())[0])->toBe('H1 | Welkom bij de club | Hero | 1 | opens');

    // The skipped level opens the title of the card, in its item; H3 puts the structure in order.
    $shell->click('[data-slot="headings-signals"] .kopsignaal:nth-child(1) [data-slot="headings-signal-action"]');

    expect($shell->script(waitUntil("document.activeElement?.closest('[data-path=\"kaarten.0.titel\"]')")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="crumb-strip"]', 'Kaarten')
        ->assertSeeIn('[data-slot="crumb-item"]', 'Trainen');
    $shell->script(markFrame());
    $shell->click('[data-path="kaarten.0.titel"] [data-slot="level"]')
        ->click('[data-path="kaarten.0.titel"] [role="option"]:nth-child(3)');

    expect($shell->script(waitUntil(frameReloaded().' && '.siteInFrame()."?.querySelector('[data-cms-strip=\"cards\"] li h3')?.textContent === 'Trainen'")))->toBeTrue();

    $shell->click('[data-slot="back"]')
        ->click('[data-slot="structure-back"]');

    expect($shell->script(waitUntil(headingSignals().'.length === 0')))->toBeTrue();

    $shell->assertSeeIn('[data-slot="headings-fine"]', 'De koppen staan in orde. Eén H1, geen niveau overgeslagen, geen lege kop.')
        ->assertAttribute('[data-slot="head-tab-headings"]', 'aria-selected', 'true')
        ->assertNoJavaScriptErrors();
});

it('opens the field of a heading from the list, and goes back to the headings', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    $shell = openHeadings($this->page, 4);

    $shell->assertAttribute('[data-slot="headings-list"] li:nth-child(2) button', 'aria-label', 'H2, Wat we doen, Kaarten')
        ->assertMissing('[data-slot="headings-list"] li:nth-child(4) button')
        ->click('[data-slot="headings-list"] li:nth-child(2) button');

    expect($shell->script(waitUntil("document.activeElement?.closest('[data-path=\"kop\"]') && document.querySelector('[data-slot=\"structure-crumb\"]').textContent === 'Kaarten'")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="structure-back"]', 'Koppen')
        ->click('[data-slot="structure-back"]');

    expect($shell->script(waitUntil("document.activeElement === document.querySelector('[data-slot=\"headings-list\"] li:nth-child(2) button')")))->toBeTrue();

    // The opbouw tab goes back to the strips; a strip opened from there goes back to the opbouw.
    $shell->click('[data-slot="head-tab-structure"]')
        ->assertVisible('[data-slot="structure-list"]')
        ->assertMissing('[data-slot="headings"]')
        ->click('[data-strip="hero"] [data-slot="row-edit"]')
        ->assertSeeIn('[data-slot="structure-back"]', 'Opbouw')
        ->assertNoJavaScriptErrors();
});

it('shows a content manager the opbouw without the tab Koppen', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms');
    $shell = visit('/made-cms/pages/'.$this->page->id.'/edit');

    expect($shell->script(waitUntil(siteInFrame()."?.querySelector('made-cms-outlines')?.shadowRoot?.querySelectorAll('.omlijning').length === 2")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[role=\"tablist\"], [data-slot=\"headings\"]') === null"))->toBeTrue();

    $shell->assertVisible('[data-slot="structure-list"]')
        ->assertSeeIn('[data-slot="head-eyebrow"]', 'Opbouw')
        ->assertNoJavaScriptErrors();
});

it('opens the overview Koppen from the attention point of more than one h1 on the screen of the page', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    $teams = Page::factory()->published()->withMeta('Onze teams', 'Alle teams van de club.')->at('/teams')->withStrips([
        storedStrip('hero', ['kop' => ['text' => 'Onze teams', 'tag' => 'h1']], id: 'hero'),
        storedStrip('cards', ['kop' => ['text' => 'Jeugd', 'tag' => 'h1'], 'kaarten' => [
            ['id' => '7e3a4b5c-6d7e-4f8a-8b9c-1d2e3f4a5b6c', 'titel' => 'Welpen', 'tekst' => 'Op zaterdag'],
        ]], id: 'cards'),
    ])->create(['title' => 'Onze teams']);

    $screen = visit('/made-cms/pages/'.$teams->id);

    $screen->assertSee('2 keer een H1 in de stroken')
        ->assertSee('In Hero en Kaarten. Eén per pagina is genoeg; maak de andere een H2.')
        ->click('a[href$="/edit?view=headings"]');

    expect($screen->script(waitUntil("document.querySelectorAll('[data-slot=\"headings-list\"] li').length === 4")))->toBeTrue()
        ->and($screen->script(waitUntil(headingSignals().".includes('2 keer een H1')")))->toBeTrue()
        ->and($screen->script('() => location.pathname + location.search'))->toBe('/made-cms/pages/'.$teams->id.'/edit');

    $screen->assertAttribute('[data-slot="head-tab-headings"]', 'aria-selected', 'true')
        ->assertSeeIn('[data-slot="head-eyebrow"]', 'Koppen')
        ->assertMissing('[data-slot="structure-list"]')
        ->assertNoJavaScriptErrors();
});

it('opens the opbouw for a content manager at the address of the overview Koppen, and drops it from the address', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms');
    $shell = visit('/made-cms/pages/'.$this->page->id.'/edit?view=headings');

    expect($shell->script(waitUntil(siteInFrame()."?.querySelector('made-cms-outlines')?.shadowRoot?.querySelectorAll('.omlijning').length === 2")))->toBeTrue()
        ->and($shell->script('() => location.search'))->toBe('');

    $shell->assertVisible('[data-slot="structure-list"]')
        ->assertSeeIn('[data-slot="head-eyebrow"]', 'Opbouw')
        ->assertNoJavaScriptErrors();
});

it('opens rich text at a sub-heading the overview lists, and signals a skipped level the editor fixes in the text', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    // The text of the strip Tekst takes sub-headings at h3 and h4: its first h4 skips a level, the second follows an h3.
    $page = Page::factory()->published()->at('/trainen')->withStrips([
        storedStrip('hero', ['kop' => ['text' => 'Welkom bij de club', 'tag' => 'h1']], id: 'hero'),
        storedStrip('tekst', ['kop' => 'Trainen', 'tekst' => '<p>Kom langs.</p><h4>Tijden</h4><p>Elke dinsdag.</p><h3>Prijzen</h3><h4>Jeugd</h4>'], id: 'tekst'),
    ])->create(['title' => 'Trainen']);

    $shell = openHeadings($page, 6);

    expect($shell->script(headingRows()))->toBe([
        'H1 | Welkom bij de club | Hero | 1 | opens',
        'H2 | Trainen | Tekst | 2 | opens',
        'H4 | Tijden | Tekst | 4 | opens',
        'H3 | Prijzen | Tekst | 3 | opens',
        'H4 | Jeugd | Tekst | 4 | opens',
        'H2 | Contact | vast in de site | 2 | fixed',
    ])->and($shell->script(waitUntil(headingSignals().".join() === 'Na H2 komt meteen H4: H3 overgeslagen'")))->toBeTrue();

    $shell->assertSeeIn('[data-slot="headings-signals"] .kopsignaal:nth-child(1)', '“Tijden”. Kies in de tekst een ander soort kop, of maak de kop ervoor lager.')
        ->assertSeeIn('[data-slot="headings-signals"] .kopsignaal:nth-child(1) [data-slot="headings-signal-action"]', 'Open Tekst');

    // The row of the second h4 opens the text with the caret in that heading.
    $shell->click('[data-slot="headings-list"] li:nth-child(5) button');

    expect($shell->script(waitUntil("document.activeElement === document.querySelector('[data-path=\"tekst\"] [contenteditable]') && (getSelection().anchorNode?.nodeType === 1 ? getSelection().anchorNode : getSelection().anchorNode?.parentElement)?.closest('h4')?.textContent === 'Jeugd'")))->toBeTrue();

    $shell->click('[data-slot="structure-back"]');

    // The signal opens the text at the heading after the skipped level; Tussenkop puts it in order.
    $shell->click('[data-slot="headings-signals"] .kopsignaal:nth-child(1) [data-slot="headings-signal-action"]');

    expect($shell->script(waitUntil("document.activeElement === document.querySelector('[data-path=\"tekst\"] [contenteditable]') && (getSelection().anchorNode?.nodeType === 1 ? getSelection().anchorNode : getSelection().anchorNode?.parentElement)?.closest('h4')?.textContent === 'Tijden'")))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"tekst\"] [data-slot=\"block-name\"]').textContent"))->toBe('Kleine tussenkop');

    $shell->click('[data-path="tekst"] [data-slot="block"]')
        ->click('[data-path="tekst"] [data-slot="blocks"] [role="option"]:nth-child(2)');

    expect($shell->script(waitUntil(siteInFrame()."?.querySelector('[data-cms-strip=\"tekst\"] [data-cms-field=\"tekst\"] h3')?.textContent === 'Tijden'")))->toBeTrue();

    $shell->click('[data-slot="structure-back"]');

    expect($shell->script(waitUntil(headingSignals().'.length === 0')))->toBeTrue()
        ->and($shell->script(headingRows())[2])->toBe('H3 | Tijden | Tekst | 3 | opens');

    $shell->assertNoJavaScriptErrors();
});

it('says of a heading that looks like another level which level it looks like, and signals on its level only', function (): void {
    $page = Page::factory()->published()->at('/tijden')->withStrips([
        storedStrip('hero', ['kop' => ['text' => 'Welkom bij de club', 'tag' => 'h1']], id: 'hero'),
        storedStrip('tekst', ['kop' => ['text' => 'Trainingstijden', 'tag' => 'h2', 'style' => 'h3'], 'tekst' => '<p>Kom langs.</p>'], id: 'tekst'),
    ])->create(['title' => 'Tijden']);

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    $shell = openHeadings($page, 3);
    $styled = '[data-slot="headings-list"] li:nth-child(2)';

    // An H1 followed by an H2 that looks like an H3 skips no level: Google reads the element.
    expect($shell->script(headingRows()))->toBe([
        'H1 | Welkom bij de club | Hero | 1 | opens',
        'H2 | Trainingstijden | Tekst | 2 | opens',
        'H2 | Contact | vast in de site | 2 | fixed',
    ])->and($shell->script(headingSignals()))->toBe([]);

    // "als H3" is a quiet word after the text, not a box of its own.
    expect($shell->script("getComputedStyle(document.querySelector('{$styled} [data-slot=\"headings-style\"]')).borderTopStyle"))->toBe('none');

    $shell->assertSeeIn($styled.' [data-slot="headings-style"]', 'als H3')
        ->assertAttribute($styled.' button', 'aria-label', 'H2 als H3, Trainingstijden, Tekst')
        ->assertMissing('[data-slot="headings-list"] li:nth-child(1) [data-slot="headings-style"]')
        ->assertMissing('[data-slot="headings-list"] li:nth-child(3) [data-slot="headings-style"]')
        ->assertVisible('[data-slot="headings-fine"]');

    // The style the editor chooses in the panel is the one the overview shows on the way back.
    $shell->click($styled.' button');
    $shell->script(markFrame());
    $shell->click('[data-path="kop"] [data-slot="style"]')
        ->click('[data-path="kop.style"] [role="option"]:nth-child(1)');

    expect($shell->script(waitUntil(frameReloaded().' && '.siteInFrame()."?.querySelector('[data-cms-strip=\"tekst\"] [data-heading-style=\"h2\"]')")))->toBeTrue();

    $shell->click('[data-slot="structure-back"]');

    expect($shell->script(waitUntil("document.querySelector('{$styled} button')?.getAttribute('aria-label') === 'H2, Trainingstijden, Tekst'")))->toBeTrue();

    $shell->assertMissing($styled.' [data-slot="headings-style"]')
        ->assertNoJavaScriptErrors();
});
