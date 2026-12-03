<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    useWorkbenchSite();

    useReleaseNotes([
        '0.1.0' => [...releaseNote('2026-11-27', new: ['first' => 'Bewerken op de site']), 'title' => 'De eerste versie'],
        '0.2.0' => [...releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']), 'title' => 'Je site wordt beter gevonden'],
    ]);
    runningPackage('v0.2.0');

    $this->live = [
        storedStrip('hero', ['kop' => 'Onze teams'], id: 'hero'),
        storedStrip('cards', ['kop' => 'Wat we doen', 'kaarten' => [['id' => 'f2c1d6a8-3b4e-4c5d-8e9f-0a1b2c3d4e5f', 'titel' => 'Trainen']]], id: 'cards'),
    ];
    $this->page = Page::factory()->published()->at('/teams')->withStrips($this->live)->create(['title' => 'Teams']);

    // Saw every version: no pill and no line in the bar, so the account menu is the only way to what is new.
    $this->editor = Editor::factory()->withRoles(Role::Admin)->sawWhatsNew('0.2.0')->create([
        'name' => 'Menno Tempelaar',
        'email' => 'redacteur@example.com',
    ]);
    $this->actingAs($this->editor, 'made-cms');
});

/** A JavaScript expression for the element that has the focus, also inside the shadow root of the launcher. */
function focusedAccountElement(): string
{
    return '(() => { let element = document.activeElement; while (element?.shadowRoot?.activeElement) { element = element.shadowRoot.activeElement; } return element; })()';
}

/** A JavaScript expression for what the focused element is: the button, an item by its text, or another tag. */
function accountFocus(): string
{
    $focused = focusedAccountElement();

    return "() => { const element = {$focused}; if (element?.matches('[data-account-toggle]')) { return 'button'; } if (element?.matches('[role=\"menuitem\"]')) { return element.firstChild.textContent.trim(); } return element?.localName ?? null; }";
}

/** A JavaScript expression for whether the account menu of the document is open, and its button says so. */
function accountOpen(string $root = 'document'): string
{
    return "() => { const menu = {$root}.querySelector('[data-account]'); return menu.open && menu.querySelector('summary').getAttribute('aria-expanded') === 'true'; }";
}

/** Waits until account.js runs: the button of the menu then stops the details element from opening by itself. */
function waitForAccountScript(mixed $screen): void
{
    expect($screen->script(waitUntil("[...document.scripts].some((script) => script.src.includes('account.js'))")))->toBeTrue();
}

it('opens the menu of the shell with the focus on its first item, goes along its items and closes with Escape', function (): void {
    $screen = visit('/made-cms/start')->resize(1280, 800);
    waitForAccountScript($screen);

    $screen->click('summary.avatarknop');

    expect($screen->script(accountOpen()))->toBeTrue()
        ->and($screen->script(accountFocus()))->toBe('Wat is er nieuw');

    $screen->assertSeeIn('.accountmenu', 'Menno Tempelaar')
        ->assertSeeIn('.accountmenu', 'Admin · redacteur@example.com')
        ->assertSeeIn('.accountmenu', 'versie 0.2.0');

    $screen->keys('a[data-account-whats-new]', 'ArrowDown');
    expect($screen->script(accountFocus()))->toBe('Uitloggen');

    $screen->keys('form[data-account-logout] button', 'ArrowDown');
    expect($screen->script(accountFocus()))->toBe('Wat is er nieuw');

    $screen->keys('a[data-account-whats-new]', 'End');
    expect($screen->script(accountFocus()))->toBe('Uitloggen');

    $screen->keys('form[data-account-logout] button', 'Escape');

    expect($screen->script(accountOpen()))->toBeFalse()
        ->and($screen->script(accountFocus()))->toBe('button');

    $screen->assertNoJavaScriptErrors();
});

it('closes the menu of the shell with a click beside it, with the focus back on the button', function (): void {
    $screen = visit('/made-cms/start')->resize(1280, 800);
    waitForAccountScript($screen);

    $screen->click('summary.avatarknop')->click('.sitenaam');

    expect($screen->script(accountOpen()))->toBeFalse()
        ->and($screen->script(accountFocus()))->toBe('button');
});

it('closes the menu of the shell when the focus leaves it, and opens it on the last item with arrow up', function (): void {
    $screen = visit('/made-cms/start')->resize(1280, 800);
    waitForAccountScript($screen);

    $screen->keys('summary.avatarknop', 'ArrowUp');

    expect($screen->script(accountOpen()))->toBeTrue()
        ->and($screen->script(accountFocus()))->toBe('Uitloggen');

    $screen->keys('form[data-account-logout] button', 'Tab');

    expect($screen->script(accountOpen()))->toBeFalse();
});

it('logs out from the menu of the shell and lands at the login', function (): void {
    $screen = visit('/made-cms/start')->resize(1280, 800);
    waitForAccountScript($screen);

    $screen->click('summary.avatarknop')
        ->click('form[data-account-logout] button')
        ->assertPathIs('/made-cms')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('[data-account]')"))->toBeNull();
});

it('shows the menu of the shell on its own surface in the light and the dark theme', function (bool $dark, string $surface): void {
    $screen = ($dark ? visit('/made-cms/start')->inDarkMode() : visit('/made-cms/start'))->resize(1280, 800);
    waitForAccountScript($screen);
    $screen->click('summary.avatarknop');

    expect($screen->script("() => getComputedStyle(document.querySelector('.accountmenu')).backgroundColor"))->toBe($surface);
})->with([
    'light' => [false, 'rgb(251, 250, 245)'],
    'dark' => [true, 'rgb(27, 61, 54)'],
]);

it('hangs the menu of the shell under the whole header on a phone, inside the screen', function (): void {
    $screen = visit('/made-cms/start')->resize(390, 800);
    waitForAccountScript($screen);

    $screen->click('summary.avatarknop');
    $screen->script(waitUntil("document.querySelector('.accountmenu').getAnimations().length === 0"));

    $box = $screen->script("() => { const box = document.querySelector('.accountmenu').getBoundingClientRect(); return [Math.round(box.left), Math.round(box.right), Math.round(box.top - document.querySelector('.kopbalk').getBoundingClientRect().bottom)]; }");

    // 8 px under the header, of which its line at the bottom takes 1.
    expect($box)->toBe([16, 374, 7]);
});

it('opens the panel of what is new from the menu of the edit shell, with the focus back on the button after it', function (): void {
    $shell = visit('/made-cms/pages/'.$this->page->id.'/edit')->resize(1280, 800);
    waitForAccountScript($shell);

    $shell->click('.bewerkbalk summary.avatarknop')
        ->click('a[data-account-whats-new]');

    expect($shell->script("() => document.querySelector('.nieuwpaneel').matches(':modal')"))->toBeTrue()
        ->and($shell->script(accountOpen()))->toBeFalse();

    $shell->keys('.nieuwpaneel', 'Escape');
    $shell->script(waitUntil("! document.querySelector('.nieuwpaneel').open"));

    expect($shell->script(waitUntil("document.activeElement?.matches('[data-account-toggle]') === true")))->toBeTrue()
        ->and($shell->script('() => location.pathname'))->toBe('/made-cms/pages/'.$this->page->id.'/edit');
});

it('keeps the button of the edit shell on a phone and hangs the menu under the whole bar', function (): void {
    $shell = visit('/made-cms/pages/'.$this->page->id.'/edit')->resize(390, 800);
    waitForAccountScript($shell);

    $shell->click('.bewerkbalk summary.avatarknop');
    $shell->script(waitUntil("document.querySelector('.accountmenu').getAnimations().length === 0"));

    $box = $shell->script("() => { const box = document.querySelector('.accountmenu').getBoundingClientRect(); return [Math.round(box.left), Math.round(box.right), Math.round(box.top - document.querySelector('.bewerkbalk').getBoundingClientRect().bottom)]; }");

    expect($box)->toBe([16, 374, 8]);
});

it('stores what is typed before it logs out from the edit shell', function (): void {
    $shell = openStrip($this->page, 'hero', "document.querySelector('[data-path=\"kop\"] input') !== null");
    waitForAccountScript($shell);

    $shell->type('[data-path="kop"] input', 'Al onze teams');
    $shell->click('.bewerkbalk summary.avatarknop')
        ->click('form[data-account-logout] button')
        ->assertPathIs('/made-cms');

    expect(draftOf($this->page, 'hero')['values']['kop'] ?? null)->toBe(['text' => 'Al onze teams', 'tag' => 'h2']);
});

it('opens the menu of the edit bar on the site and closes it with Escape and a click beside it', function (): void {
    $site = visit('/teams')->resize(1280, 800);

    expect($site->script(waitUntil("document.querySelector('made-cms-launcher')?.dataset.view === 'edit_bar'")))->toBeTrue();
    waitForAccountScript($site);

    $root = "document.querySelector('made-cms-launcher').shadowRoot";

    $site->click('.balk summary.avatarknop');

    expect($site->script(accountOpen($root)))->toBeTrue()
        ->and($site->script(accountFocus()))->toBe('Wat is er nieuw');

    $site->assertSeeIn('.accountmenu', 'Menno Tempelaar')
        ->assertSeeIn('.accountmenu', 'versie 0.2.0');

    $site->keys('.balk a[data-account-whats-new]', 'Escape');

    expect($site->script(accountOpen($root)))->toBeFalse()
        ->and($site->script(accountFocus()))->toBe('button');

    $site->click('.balk summary.avatarknop')->click('.balk-pagina');

    expect($site->script(accountOpen($root)))->toBeFalse()
        ->and($site->script(accountFocus()))->toBe('button');
});

it('logs out from the menu of the edit bar on the site and slides the bar away', function (): void {
    $site = visit('/teams')->resize(1280, 800);

    expect($site->script(waitUntil("document.querySelector('made-cms-launcher')?.dataset.view === 'edit_bar'")))->toBeTrue();
    waitForAccountScript($site);

    $site->click('.balk summary.avatarknop')->click('.balk form[data-account-logout] button');

    expect($site->script(waitUntil("document.querySelector('made-cms-launcher')?.dataset.view !== 'edit_bar'")))->toBeTrue()
        ->and($site->script('() => location.pathname'))->toBe('/teams')
        ->and($site->script("() => document.querySelector('made-cms-launcher').shadowRoot.querySelector('[data-slot=\"account-name\"]').textContent"))->toBe('');
});
