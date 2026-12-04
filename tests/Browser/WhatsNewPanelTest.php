<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);

    useReleaseNotes([
        '0.1.0' => [...releaseNote('2026-11-27', new: ['first' => 'Bewerken op de site']), 'title' => 'De eerste versie'],
        '0.2.0' => [...releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']), 'title' => 'Je site wordt beter gevonden', 'announcement' => 'Vier nieuwe werklijsten.'],
    ]);
    runningPackage('v0.2.0');
});

/**
 * Logs in an owner who saw the notes up to a version.
 */
function editorWhoSaw(string $version): Editor
{
    $editor = Editor::factory()->withRoles(Role::Owner)->sawWhatsNew($version)->create();
    test()->actingAs($editor, 'made-cms');

    return $editor;
}

it('opens the panel from the pill, notes the version as seen, and takes the news away when it closes', function (): void {
    $editor = editorWhoSaw('0.1.0');
    $screen = visit('/made-cms/start')->resize(1280, 800);

    $screen->assertSee('Vier nieuwe werklijsten.')
        ->click('.nieuwpil')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('.nieuwpaneel').matches(':modal')"))->toBeTrue()
        ->and($screen->script("() => document.activeElement.getAttribute('aria-label')"))->toBe('Sluiten')
        ->and($screen->script("() => document.querySelector('.nieuwpil').getAttribute('aria-expanded')"))->toBe('true');

    $screen->keys('.nieuwpaneel', 'Escape');
    $screen->script(waitUntil("document.querySelector('.nieuwpil') === null"));

    expect($screen->script("() => document.querySelector('.nieuwpaneel').open"))->toBeFalse()
        ->and($screen->script("() => document.querySelector('.nieuwkaart, .badge')"))->toBeNull()
        ->and($screen->script('() => document.activeElement.id'))->toBe('made-cms-titel')
        ->and($editor->fresh()?->whats_new_seen)->toBe('0.2.0');
});

it('opens from the line at the foot of Start, folds a version open and closes with a click beside it', function (): void {
    editorWhoSaw('0.2.0');
    $screen = visit('/made-cms/start')->resize(1280, 800);

    $screen->assertSee('Je werkt met Made CMS 0.2.0')
        ->click('.voetnoot a[data-whats-new-open]')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.getElementById('made-cms-versie-0-1-0').hidden"))->toBeTrue();

    $screen->click('[data-whats-new-fold]');

    expect($screen->script("() => document.getElementById('made-cms-versie-0-1-0').hidden"))->toBeFalse()
        ->and($screen->script("() => document.querySelector('[data-whats-new-fold]').textContent.trim()"))->toBe('Minder tonen');

    $click = fn (int $x): string => "() => { const panel = document.querySelector('.nieuwpaneel'); const at = { bubbles: true, button: 0, clientX: {$x}, clientY: 300 }; panel.dispatchEvent(new PointerEvent('pointerdown', at)); panel.dispatchEvent(new MouseEvent('click', at)); return panel.open; }";

    expect($screen->script($click(1000)))->toBeTrue()
        ->and($screen->script($click(100)))->toBeFalse();

    // The browser gives the focus back at once, the close event that says the link is no longer expanded follows.
    $screen->script(waitUntil("document.querySelector('.voetnoot a').getAttribute('aria-expanded') === 'false'"));

    expect($screen->script("() => document.activeElement.matches('.voetnoot a')"))->toBeTrue();
});

it('opens from the card and closes with its cross, with the focus on the title once the card went', function (): void {
    editorWhoSaw('0.1.0');
    $screen = visit('/made-cms/start')->resize(1280, 800);

    $screen->click('.nieuwkaart a[data-whats-new-open]')
        ->assertNoJavaScriptErrors()
        ->click('[data-whats-new-close]');

    $screen->script(waitUntil("document.querySelector('.nieuwkaart') === null"));

    expect($screen->script("() => document.querySelector('.nieuwpaneel').open"))->toBeFalse()
        ->and($screen->script('() => document.activeElement.id'))->toBe('made-cms-titel');
});

it('closes the notice on the card without the panel and without leaving Start', function (): void {
    $editor = editorWhoSaw('0.1.0');
    $screen = visit('/made-cms/start')->resize(1280, 800);

    $screen->script('() => { window.madeCmsStayed = true; }');
    $screen->click('.nieuwkaart .nieuw-sluit')
        ->assertNoJavaScriptErrors();

    $screen->script(waitUntil("document.querySelector('.nieuwkaart, .nieuwpil, .badge') === null"));

    expect($screen->script('() => window.madeCmsStayed === true'))->toBeTrue()
        ->and($screen->script("() => document.querySelector('.nieuwpaneel').open"))->toBeFalse()
        ->and($screen->script('() => document.activeElement.id'))->toBe('made-cms-titel')
        ->and($editor->fresh()?->whats_new_seen)->toBe('0.2.0');
});

it('opens and closes an earlier version on the page of every version, with the focus on its button', function (): void {
    editorWhoSaw('0.1.0');
    $screen = visit('/made-cms/whats-new')->resize(1280, 800);

    $screen->assertSee('Je site wordt beter gevonden')
        ->assertSee('De eerste versie')
        ->assertNoJavaScriptErrors();

    expect($screen->script(waitUntil("document.querySelector('[data-whats-new-fold]').hidden === false")))->toBeTrue()
        ->and($screen->script("() => document.getElementById('made-cms-versie-0-1-0').hidden"))->toBeTrue()
        ->and($screen->script("() => document.getElementById('made-cms-versie-0-2-0').hidden"))->toBeFalse()
        ->and($screen->script("() => document.querySelectorAll('[data-whats-new-fold]').length"))->toBe(1);

    $screen->click('[data-whats-new-fold]');

    expect($screen->script("() => document.getElementById('made-cms-versie-0-1-0').hidden"))->toBeFalse()
        ->and($screen->script("() => document.querySelector('[data-whats-new-fold]').getAttribute('aria-expanded')"))->toBe('true')
        ->and($screen->script("() => document.querySelector('[data-whats-new-fold]').textContent.trim()"))->toBe('Minder tonen')
        ->and($screen->script("() => document.activeElement.matches('[data-whats-new-fold]')"))->toBeTrue();

    $screen->assertSeeIn('#made-cms-versie-0-1-0', 'Bewerken op de site')
        ->click('[data-whats-new-fold]');

    expect($screen->script("() => document.getElementById('made-cms-versie-0-1-0').hidden"))->toBeTrue()
        ->and($screen->script("() => document.querySelector('[data-whats-new-fold]').getAttribute('aria-expanded')"))->toBe('false')
        ->and($screen->script("() => document.querySelector('[data-whats-new-fold]').textContent.trim()"))->toBe('Lees wat er in 0.1.0 zat');

    $screen->assertNoJavaScriptErrors();
});
