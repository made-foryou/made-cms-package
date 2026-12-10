<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useWorkbenchSite();

    $this->overview = Page::factory()->published()->at('/nieuws')
        ->withStrips([storedStrip('tekst', ['kop' => 'Wat er speelt'], id: 'inleiding')])
        ->create(['title' => 'Nieuws', 'slug' => 'nieuws', 'type' => 'nieuwsoverzicht']);
    Page::factory()->article($this->overview)->published()->at('/nieuws/open-dag')->datedAt(now()->subDay())
        ->withStrips([storedStrip('tekst', ['tekst' => '<p>De tekst die bezoekers nu lezen.</p>'])])
        ->withDraft([storedStrip('tekst', ['tekst' => '<p>Een nieuwe tekst in het concept.</p>'])])
        ->create(['title' => 'De open dag', 'slug' => 'open-dag']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/**
 * A JavaScript expression for the strips the edit shell outlined in the frame.
 */
function outlinedNewsStrips(): string
{
    return "[...(document.querySelector('.bewerkframe')?.contentDocument?.querySelector('made-cms-outlines')?.shadowRoot?.querySelectorAll('.omlijning') ?? [])].map((outline) => outline.dataset.strip)";
}

it('outlines only the strips of the overview page, not the articles the site lists below them', function (): void {
    $shell = visit('/made-cms/pages/'.$this->overview->id.'/edit');

    expect($shell->script(waitUntil(outlinedNewsStrips().".join() === 'inleiding'")))->toBeTrue();

    $shell->withinFrame('.bewerkframe', function ($frame): void {
        $frame->assertSee('De open dag')
            ->assertSee('De tekst die bezoekers nu lezen.')
            ->assertDontSee('Een nieuwe tekst in het concept.');
    });

    expect($shell->script("() => document.querySelector('.bewerkframe').contentDocument.querySelector('[data-bericht]').closest('[data-cms-strip]')"))->toBeNull();

    $shell->assertSeeIn('[data-slot="structure-list"]', 'Tekst')
        ->assertNoJavaScriptErrors();
});

it('keeps the frame on the overview page when the editor clicks an article', function (): void {
    $shell = visit('/made-cms/pages/'.$this->overview->id.'/edit');

    expect($shell->script(waitUntil(outlinedNewsStrips().".join() === 'inleiding'")))->toBeTrue();

    $shell->withinFrame('.bewerkframe', fn ($frame) => $frame->click('[data-bericht] a'));

    expect($shell->script(valueAfter("document.querySelector('.bewerkframe').contentWindow.location.pathname")))->toBe('/nieuws');

    $shell->assertNoJavaScriptErrors();
});
