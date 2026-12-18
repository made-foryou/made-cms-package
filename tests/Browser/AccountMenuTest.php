<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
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

    return "() => { const element = {$focused}; if (element?.matches('[data-account-toggle]')) { return 'button'; } if (element?.matches('[role^=\"menuitem\"]')) { return element.firstChild.textContent.trim(); } return element?.localName ?? null; }";
}

/** A JavaScript expression for whether the account menu of the document is open, and its button says so. */
function accountOpen(string $root = 'document'): string
{
    return "() => { const menu = {$root}.querySelector('[data-account]'); return menu.open && menu.querySelector('summary').getAttribute('aria-expanded') === 'true'; }";
}

/**
 * Waits until account.js runs: the button of the menu then stops the details element from opening by itself. Its element
 * in the page does not say so, because the page also finishes loading when the request for the script failed. Importing
 * the same address does: it waits for the module of the page, never runs it twice, and fails when it cannot load.
 */
function waitForAccountScript(mixed $screen): void
{
    expect($screen->script("() => import([...document.scripts].find((script) => script.src.includes('account.js')).src).then(() => true)"))->toBeTrue();
}

it('opens the menu of the shell with the focus on its first item, goes along its items and closes with Escape', function (): void {
    $screen = visit('/made-cms/start')->resize(1280, 800);
    waitForAccountScript($screen);

    $screen->click('summary.avatarknop');

    // The themes come first: the menu opens on Systeem and the arrows go along the themes and the items.
    expect($screen->script(accountOpen()))->toBeTrue()
        ->and($screen->script(accountFocus()))->toBe('Systeem');

    $screen->assertSeeIn('.accountmenu', 'Menno Tempelaar')
        ->assertSeeIn('.accountmenu', 'Admin · redacteur@example.com')
        ->assertSeeIn('.accountmenu', 'versie 0.2.0');

    $screen->keys('button.themaknop[value="system"]', 'ArrowDown');
    expect($screen->script(accountFocus()))->toBe('Licht');

    $screen->keys('button.themaknop[value="dark"]', 'ArrowDown');
    expect($screen->script(accountFocus()))->toBe('Je account');

    $screen->keys('a[data-account-page]', 'ArrowDown');
    expect($screen->script(accountFocus()))->toBe('Wat is er nieuw');

    $screen->keys('a[data-account-whats-new]', 'ArrowDown');
    expect($screen->script(accountFocus()))->toBe('Uitloggen');

    $screen->keys('form[data-account-logout] button', 'ArrowDown');
    expect($screen->script(accountFocus()))->toBe('Systeem');

    $screen->keys('button.themaknop[value="system"]', 'End');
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
        ->and($site->script(accountFocus()))->toBe('Systeem');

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

/** A JavaScript expression for how the shell looks now: its theme, the media of its dark styles, its controls and the menu. */
function shellLook(): string
{
    return "() => ({ theme: document.documentElement.dataset.theme, dark: document.querySelector('link[data-theme-dark]').media, scheme: getComputedStyle(document.documentElement).colorScheme, surface: getComputedStyle(document.querySelector('.accountmenu')).backgroundColor })";
}

/** A JavaScript expression for which themes the menu of the document checks. */
function checkedThemes(string $root = 'document'): string
{
    return "() => [...{$root}.querySelectorAll('.themaknop')].map((button) => button.getAttribute('aria-checked'))";
}

/** Waits until the browser has the answers of this many choices of a theme. */
function waitForThemeAnswers(mixed $screen, int $count = 1): void
{
    expect($screen->script(waitUntil("performance.getEntriesByType('resource').filter((entry) => entry.name.includes('/account/theme')).length >= {$count}")))->toBeTrue();
}

it('shows the theme the editor chooses at once, keeps the menu open on it and keeps it after a reload', function (): void {
    $screen = visit('/made-cms/start')->resize(1280, 800);
    waitForAccountScript($screen);
    $screen->script('() => { window.madeCmsStayed = true; }');

    $screen->click('summary.avatarknop')->click('button.themaknop[value="dark"]');

    expect($screen->script(shellLook()))->toBe(['theme' => 'dark', 'dark' => 'all', 'scheme' => 'dark', 'surface' => 'rgb(27, 61, 54)'])
        ->and($screen->script("() => document.querySelector('meta[name=\"color-scheme\"]').content"))->toBe('dark')
        ->and($screen->script("() => [...document.querySelectorAll('meta[name=\"theme-color\"]')].map((meta) => meta.content)"))->toBe(['#0e2b26', '#0e2b26'])
        ->and($screen->script('() => window.madeCmsStayed === true'))->toBeTrue()
        ->and($screen->script(accountOpen()))->toBeTrue()
        ->and($screen->script(accountFocus()))->toBe('Donker')
        ->and($screen->script(checkedThemes()))->toBe(['false', 'false', 'true']);

    waitForThemeAnswers($screen);

    expect($this->editor->refresh()->theme)->toBe(Theme::Dark);

    $screen->refresh()->click('summary.avatarknop');

    expect($screen->script(shellLook()))->toBe(['theme' => 'dark', 'dark' => 'all', 'scheme' => 'dark', 'surface' => 'rgb(27, 61, 54)'])
        ->and($screen->script(checkedThemes()))->toBe(['false', 'false', 'true']);

    $screen->assertNoJavaScriptErrors();
});

it('shows the light theme on a computer in dark mode once the editor chooses it', function (): void {
    $screen = visit('/made-cms/start')->inDarkMode()->resize(1280, 800);
    waitForAccountScript($screen);

    $screen->click('summary.avatarknop');

    expect($screen->script(shellLook()))->toBe(['theme' => 'system', 'dark' => '(prefers-color-scheme: dark)', 'scheme' => 'dark', 'surface' => 'rgb(27, 61, 54)']);

    $screen->click('button.themaknop[value="light"]');

    expect($screen->script(shellLook()))->toBe(['theme' => 'light', 'dark' => 'not all', 'scheme' => 'light', 'surface' => 'rgb(251, 250, 245)']);
});

it('chooses a theme with the keyboard and stays in the menu', function (): void {
    $screen = visit('/made-cms/start')->resize(1280, 800);
    waitForAccountScript($screen);

    $screen->keys('summary.avatarknop', 'ArrowDown');
    $screen->keys('button.themaknop[value="system"]', 'ArrowDown');
    $screen->keys('button.themaknop[value="light"]', 'Enter');

    expect($screen->script(accountOpen()))->toBeTrue()
        ->and($screen->script(accountFocus()))->toBe('Licht')
        ->and($screen->script(checkedThemes()))->toBe(['false', 'true', 'false']);

    waitForThemeAnswers($screen);

    expect($this->editor->refresh()->theme)->toBe(Theme::Light);
});

it('keeps the last of two choices in a row', function (): void {
    $screen = visit('/made-cms/start')->resize(1280, 800);
    waitForAccountScript($screen);

    $screen->click('summary.avatarknop');
    $screen->script("() => { document.querySelector('button.themaknop[value=\"dark\"]').click(); document.querySelector('button.themaknop[value=\"light\"]').click(); }");
    waitForThemeAnswers($screen, 2);

    expect($screen->script('() => document.documentElement.dataset.theme'))->toBe('light')
        ->and($this->editor->refresh()->theme)->toBe(Theme::Light);
});

it('brings the theme stored last back when the server does not store the choice', function (): void {
    $screen = visit('/made-cms/start')->resize(1280, 800);
    waitForAccountScript($screen);
    $screen->script("() => { const fetch = window.fetch; window.fetch = (url, init) => String(url).includes('/account/theme') ? Promise.resolve(new Response(null, { status: 500 })) : fetch(url, init); }");

    $screen->click('summary.avatarknop')->click('button.themaknop[value="dark"]');

    expect($screen->script(waitUntil("document.documentElement.dataset.theme === 'system'")))->toBeTrue()
        ->and($screen->script(checkedThemes()))->toBe(['true', 'false', 'false'])
        ->and($screen->script("() => document.querySelector('link[data-theme-dark]').media"))->toBe('(prefers-color-scheme: dark)')
        ->and($this->editor->refresh()->theme)->toBe(Theme::System);
});

it('recolours the edit shell at once and leaves the site in its frame alone', function (): void {
    $shell = visit('/made-cms/pages/'.$this->page->id.'/edit')->resize(1280, 800);
    waitForAccountScript($shell);

    expect($shell->script(waitUntil("document.querySelector('.bewerkframe').contentDocument?.querySelector('[data-cms-strip]') !== null")))->toBeTrue();

    $frame = "document.querySelector('.bewerkframe').contentWindow";
    $shell->script("() => { {$frame}.madeCmsStayed = true; }");
    $site = $shell->script("() => [{$frame}.document.documentElement.getAttribute('data-theme'), getComputedStyle({$frame}.document.body).backgroundColor]");

    $shell->click('.bewerkbalk summary.avatarknop')->click('.bewerkbalk button.themaknop[value="dark"]');

    expect($shell->script("() => getComputedStyle(document.querySelector('.bewerkpaneel')).backgroundColor"))->toBe('rgb(14, 43, 38)')
        ->and($shell->script("() => {$frame}.madeCmsStayed === true"))->toBeTrue()
        ->and($shell->script("() => [{$frame}.document.documentElement.getAttribute('data-theme'), getComputedStyle({$frame}.document.body).backgroundColor]"))->toBe($site);

    waitForThemeAnswers($shell);

    expect($this->editor->refresh()->theme)->toBe(Theme::Dark);
});

it('shows the theme chosen in the edit bar on the site only in the launcher, also after logging out', function (): void {
    $site = visit('/teams')->resize(1280, 800);

    expect($site->script(waitUntil("document.querySelector('made-cms-launcher')?.dataset.view === 'edit_bar'")))->toBeTrue();
    waitForAccountScript($site);

    $root = "document.querySelector('made-cms-launcher').shadowRoot";
    $look = "() => [document.querySelector('made-cms-launcher').dataset.madeCmsTheme, {$root}.querySelector('link[data-theme-dark]').media, document.documentElement.getAttributeNames().join(' '), document.querySelectorAll('link[data-theme-dark]').length]";
    $html = $site->script("() => document.documentElement.getAttributeNames().join(' ')");

    $site->click('.balk summary.avatarknop')->click('.balk button.themaknop[value="dark"]');

    expect($site->script($look))->toBe(['dark', 'all', $html, 0])
        ->and($site->script(checkedThemes($root)))->toBe(['false', 'false', 'true']);

    waitForThemeAnswers($site);

    expect($this->editor->refresh()->theme)->toBe(Theme::Dark);

    $site->click('.balk form[data-account-logout] button');

    expect($site->script(waitUntil("document.querySelector('made-cms-launcher')?.dataset.view !== 'edit_bar'")))->toBeTrue()
        ->and($site->script($look))->toBe(['dark', 'all', $html, 0]);

    $site->assertNoJavaScriptErrors();
});

it('keeps the theme chosen on the site when the host restores the page with the launcher of its first render', function (string $restore): void {
    $site = visit('/teams')->resize(1280, 800);

    expect($site->script(waitUntil("document.querySelector('made-cms-launcher')?.dataset.view === 'edit_bar'")))->toBeTrue();
    waitForAccountScript($site);

    $site->click('.balk summary.avatarknop')->click('.balk button.themaknop[value="dark"]');
    waitForThemeAnswers($site);

    $site->script($restore);

    $root = "document.querySelector('made-cms-launcher').shadowRoot";

    expect($site->script(waitUntil("document.querySelector('made-cms-launcher')?.hasAttribute('data-ready')")))->toBeTrue()
        ->and($site->script("() => [document.querySelector('made-cms-launcher').dataset.madeCmsTheme, {$root}.querySelector('link[data-theme-dark]').media]"))->toBe(['dark', 'all'])
        ->and($site->script(checkedThemes($root)))->toBe(['false', 'false', 'true']);

    $site->assertNoJavaScriptErrors();
})->with([
    // Turbo caches a copy of the page, the clonable shadow root included, and shows it again on the way back.
    'a copy with its shadow root' => "() => { const launcher = document.querySelector('made-cms-launcher'); launcher.replaceWith(launcher.cloneNode(true)); }",
    // Livewire keeps the page as html, which holds no shadow root: the launcher builds it again from its markup.
    'the element without its shadow root' => "() => { const launcher = document.querySelector('made-cms-launcher'); const copy = document.createElement('made-cms-launcher'); [...launcher.attributes].filter((attribute) => attribute.name !== 'data-ready').forEach((attribute) => copy.setAttribute(attribute.name, attribute.value)); launcher.replaceWith(copy); }",
]);
