<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useWorkbenchSite();

    useReleaseNotes([
        '0.1.0' => [...releaseNote('2026-11-27', new: ['first' => 'Bewerken op de site']), 'title' => 'De eerste versie'],
        '0.2.0' => [
            ...releaseNote('2026-12-02', new: ['meta' => ['title' => 'Meta-overzicht', 'screen' => 'meta-tags']]),
            'title' => 'Je site wordt beter gevonden',
            'bar' => 'Onder meer het Meta-overzicht',
        ],
    ]);
    runningPackage('v0.2.0');

    $this->live = [
        storedStrip('hero', ['kop' => 'Welkom bij de club', 'knoppen' => []], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen', 'kaarten' => [['id' => 'f2c1d6a8-3b4e-4c5d-8e9f-0a1b2c3d4e5f', 'titel' => 'Trainen']]], id: 'cards'),
    ];

    $this->editor = Editor::factory()->withRoles(Role::Admin)->sawWhatsNew('0.1.0')->create();
    $this->actingAs($this->editor, 'made-cms');
});

/**
 * Opens the edit shell of the page and waits until the site in its frame is outlined, with a flag in the frame that a
 * reload takes away.
 */
function shellWithNews(Page $page, int $width = 1280): mixed
{
    $shell = visit('/made-cms/pages/'.$page->id.'/edit')->resize($width, 800);

    expect($shell->script(waitUntil(siteInFrame()."?.querySelector('made-cms-outlines')?.shadowRoot?.querySelectorAll('.omlijning').length === 2")))->toBeTrue();

    $shell->script("() => { window.madeCmsStayed = true; document.querySelector('.bewerkframe').contentWindow.madeCmsStayed = true; }");

    return $shell;
}

/**
 * A JavaScript expression for the height of the edit bar.
 */
function barHeight(): string
{
    return "() => document.querySelector('.bewerkbalk').getBoundingClientRect().height";
}

/**
 * A JavaScript expression for whether the shell and the site in its frame stayed without a reload.
 */
function shellStayed(): string
{
    return "() => window.madeCmsStayed === true && document.querySelector('.bewerkframe').contentWindow.madeCmsStayed === true";
}

it('says in the bar that the cms was updated, and opens the panel over the shell without reloading it', function (): void {
    $page = Page::factory()->published()->at('/')->withStrips($this->live)->create(['title' => 'Home']);

    $shell = shellWithNews($page);

    $shell->assertSeeIn('.bewerkbalk-nieuws', 'Made CMS is bijgewerkt. Onder meer het Meta-overzicht.');

    expect($shell->script(barHeight()))->toEqualWithDelta(96.6, 0.5)
        ->and($shell->script("() => document.querySelector('.bewerkpaneel').getBoundingClientRect().top"))->toEqualWithDelta(96.6, 0.5);

    $shell->click('.bewerkbalk-nieuws a[data-whats-new-open]')
        ->assertNoJavaScriptErrors();

    expect($shell->script("() => document.querySelector('.nieuwpaneel').matches(':modal')"))->toBeTrue()
        ->and($shell->script("() => document.activeElement.matches('[data-whats-new-close]')"))->toBeTrue()
        ->and($shell->script("() => document.querySelector('.bewerkbalk-nieuws a').getAttribute('aria-expanded')"))->toBe('true')
        ->and($shell->script("() => [...document.querySelectorAll('.nieuwpaneel a[href]')].map((link) => link.target + ' ' + link.rel)"))->toBe(['_blank noopener', '_blank noopener']);

    $shell->keys('.nieuwpaneel', 'Escape');
    $shell->script(waitUntil("document.querySelector('.bewerkbalk-nieuws') === null"));

    expect($shell->script("() => document.querySelector('.nieuwpaneel').open"))->toBeFalse()
        ->and($shell->script(barHeight()))->toBe(56)
        ->and($shell->script("() => document.querySelector('.bewerkpaneel').getBoundingClientRect().top"))->toBe(56)
        ->and($shell->script('() => document.activeElement.id'))->toBe('made-cms-balk')
        ->and($shell->script(shellStayed()))->toBeTrue()
        ->and($this->editor->fresh()?->whats_new_seen)->toBe('0.2.0')
        ->and(Page::query()->findOrFail($page->id)->draft_strips)->toBeNull();
});

it('closes the panel in the shell with its cross and with a click beside it', function (string $close): void {
    $page = Page::factory()->published()->at('/')->withStrips($this->live)->create(['title' => 'Home']);

    $shell = shellWithNews($page);

    $shell->click('.bewerkbalk-nieuws a[data-whats-new-open]');
    $shell->script($close);
    $shell->script(waitUntil("document.querySelector('.bewerkbalk-nieuws') === null"));

    expect($shell->script("() => document.querySelector('.nieuwpaneel').open"))->toBeFalse()
        ->and($shell->script('() => document.activeElement.id'))->toBe('made-cms-balk')
        ->and($shell->script(shellStayed()))->toBeTrue()
        ->and($this->editor->fresh()?->whats_new_seen)->toBe('0.2.0');

    $shell->assertNoJavaScriptErrors();
})->with([
    'its cross' => "() => document.querySelector('[data-whats-new-close]').click()",
    'a click beside it' => "() => { const panel = document.querySelector('.nieuwpaneel'); const at = { bubbles: true, button: 0, clientX: 100, clientY: 300 }; panel.dispatchEvent(new PointerEvent('pointerdown', at)); panel.dispatchEvent(new MouseEvent('click', at)); }",
]);

it('notes the version as seen with Sluiten, without the panel and without reloading the shell', function (): void {
    $page = Page::factory()->published()->at('/')->withStrips($this->live)->create(['title' => 'Home']);

    $shell = shellWithNews($page);

    $shell->click('.bewerkbalk-nieuws-sluit')
        ->assertNoJavaScriptErrors();

    $shell->script(waitUntil("document.querySelector('.bewerkbalk-nieuws') === null"));

    expect($shell->script("() => document.querySelector('.nieuwpaneel').open"))->toBeFalse()
        ->and($shell->script(barHeight()))->toBe(56)
        ->and($shell->script('() => document.activeElement.id'))->toBe('made-cms-balk')
        ->and($shell->script(shellStayed()))->toBeTrue()
        ->and($this->editor->fresh()?->whats_new_seen)->toBe('0.2.0');
});

it('lets a refusal of the bar go first and shows the line again once the strip is stored', function (): void {
    $draft = [storedStrip('hero', ['kop' => null, 'knoppen' => []], id: 'hero'), $this->live[1]];
    $page = Page::factory()->published()->at('/')->withStrips($this->live)->withDraft($draft)->create(['title' => 'Home']);

    $shell = shellWithNews($page);
    $line = "getComputedStyle(document.querySelector('.bewerkbalk-nieuws')).display";

    $shell->click('[data-slot="bar-publish"]');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"bar-notice\"]').textContent.trim() === 'Niet gepubliceerd: Hero — Vul Kop in.'")))->toBeTrue()
        ->and($shell->script("() => {$line}"))->toBe('none');

    $shell->type('[data-path="kop"] input', 'Samen tafeltennissen');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"bar-notice\"]').hidden && {$line} === 'flex'")))->toBeTrue()
        ->and($this->editor->fresh()?->whats_new_seen)->toBe('0.1.0');

    $shell->assertNoJavaScriptErrors();
});

it('leaves the half sentence out on a narrower screen and keeps the line to one row', function (): void {
    $page = Page::factory()->published()->at('/')->withStrips($this->live)->create(['title' => 'Home']);

    $shell = shellWithNews($page, 1024);

    $shell->assertSeeIn('.bewerkbalk-nieuws', 'Made CMS is bijgewerkt.')
        ->assertSeeIn('.bewerkbalk-nieuws', 'Lees wat er nieuw is');

    expect($shell->script("() => getComputedStyle(document.querySelector('.bewerkbalk-nieuws .lang')).display"))->toBe('none')
        ->and($shell->script(barHeight()))->toEqualWithDelta(96.6, 0.5);

    $shell->assertNoJavaScriptErrors();
});

it('keeps the slash beside the text on a phone, with the links on a row below', function (): void {
    $page = Page::factory()->published()->at('/')->withStrips($this->live)->create(['title' => 'Home']);

    $shell = shellWithNews($page, 390);

    expect($shell->script("() => {
        const box = (selector) => document.querySelector(selector).getBoundingClientRect();
        const slash = box('.bewerkbalk-nieuws-streep');
        const text = box('.bewerkbalk-nieuws-tekst');
        const links = [box('.bewerkbalk-nieuws a'), box('.bewerkbalk-nieuws-sluit')];

        return {
            beside: slash.right < text.left && slash.top < text.bottom && slash.bottom > text.top,
            below: links.every((link) => link.top >= text.bottom),
        };
    }"))->toBe(['beside' => true, 'below' => true]);

    $shell->assertNoJavaScriptErrors();
});
