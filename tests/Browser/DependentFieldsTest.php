<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

const KNOP_PAGINA = '2c5a7d1e-3f4b-4c8d-9e0f-1a2b3c4d5e6f';

beforeEach(function (): void {
    useWorkbenchSite();

    $this->page = Page::factory()->at('/over-ons')->withDraft([
        storedStrip('hero', ['kop' => 'Over ons'], id: 'hero'),
        storedStrip('kolommen', [
            'aantal' => '2',
            'kolom_1' => '<p>Eén</p>',
            'kolom_2' => '<p>Twee</p>',
            'knoppen' => [['id' => KNOP_PAGINA, 'tekst' => 'Lid worden', 'soort' => 'pagina', 'link' => ['url' => '/lid-worden']]],
        ], id: 'kolommen'),
    ])->create(['title' => 'Over ons']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/**
 * A JavaScript condition: the control of the field at the path is in the panel and hidden or shown.
 */
function fieldHidden(string $path, bool $hidden = true): string
{
    return "document.querySelector('[data-path=\"{$path}\"]')?.hidden === ".($hidden ? 'true' : 'false');
}

it('shows the fields of the columns the editor chooses, and keeps a hidden text for the session but not on the server', function (): void {
    $shell = openStrip($this->page, 'kolommen', fieldHidden('kolom_3'));

    $shell->assertVisible('[data-path="kolom_2"]');

    $shell->select('[data-path="aantal"] select', '3');

    expect($shell->script(waitUntil(fieldHidden('kolom_3', false))))->toBeTrue();

    $shell->type('[data-path="kolom_3"] [contenteditable]', 'Drie');

    expect($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'kolommen')['values']['kolom_3'] ?? null)->toBe('<p>Drie</p>');

    $shell->select('[data-path="aantal"] select', '1');

    expect($shell->script(waitUntil(fieldHidden('kolom_2').' && '.fieldHidden('kolom_3'))))->toBeTrue()
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'kolommen')['values'] ?? [])->toMatchArray(['aantal' => '1', 'kolom_2' => null, 'kolom_3' => null]);

    // Choosing three columns again brings the texts of the session back and stores them again.
    $shell->select('[data-path="aantal"] select', '3');

    expect($shell->script(waitUntil(fieldHidden('kolom_3', false))))->toBeTrue()
        ->and($shell->script("() => document.querySelector('[data-path=\"kolom_3\"] [contenteditable]').textContent"))->toBe('Drie')
        ->and($shell->script(waitUntil(savedAsDraft())))->toBeTrue()
        ->and(draftOf($this->page, 'kolommen')['values'] ?? [])->toMatchArray(['kolom_2' => '<p>Twee</p>', 'kolom_3' => '<p>Drie</p>']);

    $shell->assertNoJavaScriptErrors();
});

it('publishes a strip whose required column its choice hides', function (): void {
    $shell = openStrip($this->page, 'kolommen', fieldHidden('kolom_3'));

    $shell->click('[data-slot="bar-publish"]');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"bar-state\"]').textContent.trim() === 'Gepubliceerd'")))->toBeTrue()
        ->and(Page::query()->findOrFail($this->page->id)->strips[1]['values']['aantal'] ?? null)->toBe('2');

    $shell->assertNoJavaScriptErrors();
});

it('shows in a button the page or the document its kind goes to, and names it by its shown fields', function (): void {
    $shell = openStrip($this->page, 'kolommen', "document.querySelectorAll('[data-path=\"knoppen\"] li').length === 1");

    $shell->click('[data-path="knoppen"] li:nth-child(1) [data-slot="edit"]');

    expect($shell->script(waitUntil(fieldHidden('knoppen.0.bestand').' && '.fieldHidden('knoppen.0.link', false))))->toBeTrue();

    $shell->select('[data-path="knoppen.0.soort"] select', 'bestand');

    expect($shell->script(waitUntil(fieldHidden('knoppen.0.link').' && '.fieldHidden('knoppen.0.bestand', false))))->toBeTrue();

    $shell->assertSeeIn('[data-slot="crumb-item"]', 'Lid worden')
        ->click('[data-slot="done"]');

    // The row names the button by the fields it shows: its kind, no longer the address its hidden link holds.
    expect($shell->script(waitUntil("document.querySelector('[data-path=\"knoppen\"] li:nth-child(1) [data-slot=\"sub\"]')?.textContent === 'Een document downloaden'")))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('names no required field a new strip hides among the fields it still asks for', function (): void {
    $shell = visit('/made-cms/pages/'.$this->page->id.'/edit');

    expect($shell->script(waitUntil("document.querySelector('.bewerkframe').contentDocument?.querySelector('made-cms-outlines')?.shadowRoot?.querySelectorAll('.omlijning').length === 2")))->toBeTrue();

    $shell->click('[data-slot="structure-add"]')->click(catalogueCard('Kolommen'));

    expect($shell->script(waitUntil(fieldHidden('kolom_3'))))->toBeTrue();

    $shell->assertSeeIn('[data-slot="added-text"]', 'Toegevoegd na Kolommen.')
        ->assertDontSeeIn('[data-slot="added-text"]', 'Kolom 3')
        ->assertNoJavaScriptErrors();
});
