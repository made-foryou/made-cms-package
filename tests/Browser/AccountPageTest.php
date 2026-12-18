<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    useReleaseNotes([]);

    $this->editor = Editor::factory()->withRoles(Role::ContentManager)->create([
        'name' => 'Sam de Vries',
        'email' => 'redacteur@example.com',
    ]);
    $this->actingAs($this->editor, 'made-cms');
});

/** A JavaScript expression for which themes the page Je account shows pressed. */
function pressedThemes(): string
{
    return "() => [...document.querySelectorAll('.themakaart .segment')].map((button) => button.getAttribute('aria-pressed'))";
}

it('leads from the account menu to Je account, where the editor gives themselves another name', function (): void {
    $screen = visit('/made-cms/start')->resize(1280, 800);
    waitForAccountScript($screen);

    $screen->click('summary.avatarknop')->click('a[data-account-page]');

    $screen->assertPathIs('/made-cms/account')
        ->assertSeeIn('#made-cms-titel', 'Sam de Vries')
        ->assertSee('Je rollen op')
        ->assertSee('redacteur@example.com')
        ->assertDontSee('Niet opgeslagen');

    $screen->clear('#made-cms-name')->type('#made-cms-name', 'Sam van Dijk')
        ->assertSee('Niet opgeslagen')
        ->click('#made-cms-naam button[type="submit"]');

    $screen->assertPathIs('/made-cms/account')
        ->assertSeeIn('#made-cms-titel', 'Sam van Dijk')
        ->assertSeeIn('#made-cms-naam [data-saved-stand]', 'Opgeslagen')
        ->assertDontSee('Niet opgeslagen')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('.accountmenu-naam').textContent.trim()"))->toBe('Sam van Dijk')
        ->and($screen->script('() => location.hash'))->toBe('#made-cms-naam')
        ->and($this->editor->refresh()->name)->toBe('Sam van Dijk');
});

it('says in the card Naam that an empty name is not saved', function (): void {
    $screen = visit('/made-cms/account')->resize(1280, 800);

    // The browser checks the field itself; the server says the same for a form that skips it.
    $screen->script("() => { document.querySelector('#made-cms-name').required = false; }");
    $screen->clear('#made-cms-name')->click('#made-cms-naam button[type="submit"]');

    $screen->assertSeeIn('#made-cms-name-fout', 'Vul je naam in.')
        ->assertSeeIn('#made-cms-naam [data-unsaved-stand]', 'Niet opgeslagen');

    expect($this->editor->refresh()->name)->toBe('Sam de Vries');
});

it('shows a theme chosen on the page at once, in the account menu too, and stores it', function (): void {
    $screen = visit('/made-cms/account')->resize(1280, 800);
    waitForAccountScript($screen);
    $screen->script('() => { window.madeCmsStayed = true; }');

    $screen->click('.themakaart .segment[value="dark"]');

    expect($screen->script('() => document.documentElement.dataset.theme'))->toBe('dark')
        ->and($screen->script("() => document.querySelector('link[data-theme-dark]').media"))->toBe('all')
        ->and($screen->script('() => window.madeCmsStayed === true'))->toBeTrue()
        ->and($screen->script(pressedThemes()))->toBe(['false', 'false', 'true'])
        ->and($screen->script(checkedThemes()))->toBe(['false', 'false', 'true']);

    waitForThemeAnswers($screen);

    expect($this->editor->refresh()->theme)->toBe(Theme::Dark);

    $screen->click('summary.avatarknop')->click('button.themaknop[value="light"]');

    expect($screen->script(pressedThemes()))->toBe(['false', 'true', 'false'])
        ->and($screen->script('() => document.documentElement.dataset.theme'))->toBe('light');

    $screen->assertNoJavaScriptErrors();
});

it('chooses a theme on the page with the keyboard and keeps the focus on it', function (): void {
    $screen = visit('/made-cms/account')->resize(1280, 800);
    waitForAccountScript($screen);

    $screen->keys('.themakaart .segment[value="light"]', 'Enter');

    expect($screen->script('() => document.activeElement.value'))->toBe('light')
        ->and($screen->script(pressedThemes()))->toBe(['false', 'true', 'false']);

    $screen->keys('.themakaart .segment[value="dark"]', 'Space');

    expect($screen->script('() => document.activeElement.value'))->toBe('dark')
        ->and($screen->script(pressedThemes()))->toBe(['false', 'false', 'true']);

    waitForThemeAnswers($screen, 2);

    expect($this->editor->refresh()->theme)->toBe(Theme::Dark);
});
