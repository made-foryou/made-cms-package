<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\CreateEditor;
use Made\CmsPackage\Access\Data\NewEditor;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useWorkbenchSite();

    config(['made-cms-package.launcher.allowed_ips' => ['127.0.0.1', '::1']]);

    Page::factory()->published()->at('/')->create(['title' => 'Home']);

    $this->editor = CreateEditor::run(new NewEditor(email: 'editor@example.com', name: 'Menno Tempelaar', password: 'password', roles: [Role::Admin]));
});

it('shows the edit bar after an editor logs in with a password', function (): void {
    $page = visit('/');

    // The first visit opens the panel by itself after a moment; this test opens it by hand.
    $page->script("() => localStorage.setItem('made-cms-launcher-intro', '1')");

    $page->refresh()
        ->click('.beheer')
        ->type('#made-cms-email', 'editor@example.com')
        ->click('form[data-form="email"] button[type="submit"]')
        ->click('[data-methode="password"]')
        ->type('#made-cms-password', 'password')
        ->click('form[data-form="password"] button[type="submit"]')
        ->click('[data-form="offer"] [data-actie="done"]');

    // The panel closes, the done step lingers and the bar slides in: wait for the launcher to switch views.
    expect($page->script(waitUntil("document.querySelector('made-cms-launcher')?.dataset.view === 'edit_bar'")))->toBeTrue();

    // The account menu was empty for the visitor: the answer of the login fills it in.
    $page->assertVisible('.balk')
        ->click('.balk summary.avatarknop')
        ->assertSeeIn('.accountmenu', 'Menno Tempelaar')
        ->assertSeeIn('.accountmenu', 'Admin · editor@example.com')
        ->assertSeeIn('.accountmenu', __('made-cms-package::whats_new.menu.label'))
        ->assertSeeIn('.accountmenu', __('made-cms-package::account.logout'))
        ->assertNoJavaScriptErrors();

    expect($page->script("() => document.querySelector('made-cms-launcher').shadowRoot.querySelector('summary.avatarknop').getAttribute('aria-label')"))->toBe('Accountmenu van Menno');
});

it('opens Je account in a new tab from the offer of two factor, where setting it up starts without confirming again', function (): void {
    $page = visit('/');
    $page->script("() => localStorage.setItem('made-cms-launcher-intro', '1')");

    $page->refresh()
        ->click('.beheer')
        ->type('#made-cms-email', 'editor@example.com')
        ->click('form[data-form="email"] button[type="submit"]')
        ->click('[data-methode="password"]')
        ->type('#made-cms-password', 'password')
        ->click('form[data-form="password"] button[type="submit"]')
        ->assertVisible('[data-form="offer"] [data-actie="setup"]');

    // The tab the launcher opens is not followed here: it records the address and stays on the site.
    $page->script('() => { window.openedTabs = []; window.open = (url, target, features) => { window.openedTabs.push([url, target, features]); return null; }; }');
    $page->click('[data-form="offer"] [data-actie="setup"]');

    expect($page->script('() => window.openedTabs.map(([url, target, features]) => [new URL(url).pathname + new URL(url).search, target, features])'))->toBe([['/made-cms/account?venster=tweestaps', '_blank', 'noopener']])
        ->and($page->script(waitUntil("document.querySelector('made-cms-launcher')?.dataset.view === 'edit_bar'")))->toBeTrue();

    $page->navigate('/made-cms/account?venster=tweestaps')
        ->assertSee('Scan de code met je app')
        ->assertDontSee('Bevestig dat jij het bent')
        ->assertVisible('.qr svg')
        ->assertNoJavaScriptErrors();
});

it('gives the launcher the theme of the account after a login on the page, and stores a choice in its menu', function (): void {
    Editor::query()->whereKey($this->editor->id)->update(['theme' => Theme::Dark->value]);
    $page = visit('/');
    $page->script("() => localStorage.setItem('made-cms-launcher-intro', '1')");

    $page->refresh()
        ->click('.beheer')
        ->type('#made-cms-email', 'editor@example.com')
        ->click('form[data-form="email"] button[type="submit"]')
        ->click('[data-methode="password"]')
        ->type('#made-cms-password', 'password')
        ->click('form[data-form="password"] button[type="submit"]')
        ->click('[data-form="offer"] [data-actie="done"]');

    expect($page->script(waitUntil("document.querySelector('made-cms-launcher')?.dataset.view === 'edit_bar'")))->toBeTrue();

    $root = "document.querySelector('made-cms-launcher').shadowRoot";

    expect($page->script("() => [document.querySelector('made-cms-launcher').dataset.madeCmsTheme, {$root}.querySelector('link[data-theme-dark]').media]"))->toBe(['dark', 'all']);

    // The login renewed the token of the session: the form of the theme has the new one, so the choice is stored.
    $page->click('.balk summary.avatarknop')->click('.balk button.themaknop[value="light"]');

    expect($page->script(waitUntil("performance.getEntriesByType('resource').some((entry) => entry.name.includes('/account/theme'))")))->toBeTrue()
        ->and($this->editor->refresh()->theme)->toBe(Theme::Light)
        ->and($page->script("() => [document.querySelector('made-cms-launcher').dataset.madeCmsTheme, {$root}.querySelector('link[data-theme-dark]').media]"))->toBe(['light', 'not all']);

    $page->assertNoJavaScriptErrors();
});

it('shows the edit bar right away to an editor who is logged in', function (): void {
    /** @var Editor $editor */
    $editor = $this->editor;

    $this->actingAs($editor, 'made-cms');

    visit('/')
        ->assertVisible('.balk')
        ->assertVisible('.balk summary.avatarknop')
        ->assertNoJavaScriptErrors();
});
