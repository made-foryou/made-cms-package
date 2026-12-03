<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Http\Cookies\ThemeCookie;

it('stores the theme and answers a script without content, with the cookie for this browser', function (Role $role): void {
    $editor = Editor::factory()->withRoles($role)->create();

    $this->actingAs($editor, 'made-cms')
        ->putJson('made-cms/account/theme', ['theme' => 'dark'])
        ->assertNoContent()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertCookie(ThemeCookie::NAME, 'dark');

    expect($editor->fresh()?->theme)->toBe(Theme::Dark);
})->with(Role::cases());

it('sends a plain form back where it came from, with the cookie', function (): void {
    $editor = Editor::factory()->create();

    $this->actingAs($editor, 'made-cms')
        ->from('/made-cms/pages')
        ->put('made-cms/account/theme', ['theme' => 'light'])
        ->assertRedirect('/made-cms/pages')
        ->assertCookie(ThemeCookie::NAME, 'light');

    expect($editor->fresh()?->theme)->toBe(Theme::Light);
});

it('keeps the cookie of a browser in step with the account, also for the theme it has already', function (): void {
    $editor = Editor::factory()->withTheme(Theme::Dark)->create();

    $this->actingAs($editor, 'made-cms')
        ->putJson('made-cms/account/theme', ['theme' => 'dark'])
        ->assertNoContent()
        ->assertCookie(ThemeCookie::NAME, 'dark');
});

it('refuses a theme it does not know', function (mixed $theme): void {
    $editor = Editor::factory()->withTheme(Theme::Light)->create();

    $this->actingAs($editor, 'made-cms')
        ->putJson('made-cms/account/theme', ['theme' => $theme])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['theme' => 'Kies Systeem, Licht of Donker.'])
        ->assertCookieMissing(ThemeCookie::NAME);

    $this->actingAs($editor, 'made-cms')
        ->from('/made-cms/start')
        ->put('made-cms/account/theme', ['theme' => $theme])
        ->assertRedirect('/made-cms/start')
        ->assertSessionHasErrors('theme');

    expect($editor->fresh()?->theme)->toBe(Theme::Light);
})->with(['unknown' => ['sepia'], 'missing' => [null], 'a list' => [['dark']]]);

it('sends a guest to the login page and answers a script with 401', function (): void {
    $this->put('made-cms/account/theme', ['theme' => 'dark'])->assertRedirect(route('made-cms-package.login'));
    $this->putJson('made-cms/account/theme', ['theme' => 'dark'])->assertUnauthorized()->assertCookieMissing(ThemeCookie::NAME);
});

it('is named for the account menu that sends it', function (): void {
    expect(route('made-cms-package.account.theme', absolute: false))->toBe('/made-cms/account/theme');
});

it('keeps the cookie a year, out of reach of scripts', function (): void {
    $this->travelTo('2026-12-03 15:00:00');

    $cookie = collect($this->actingAs(Editor::factory()->create(), 'made-cms')
        ->putJson('made-cms/account/theme', ['theme' => 'dark'])
        ->headers->getCookies())->first(fn ($cookie): bool => $cookie->getName() === ThemeCookie::NAME);

    expect($cookie?->isHttpOnly())->toBeTrue()
        ->and($cookie?->getSameSite())->toBe('lax')
        ->and($cookie?->getExpiresTime())->toBe(strtotime('2027-12-03 15:00:00'));
});
