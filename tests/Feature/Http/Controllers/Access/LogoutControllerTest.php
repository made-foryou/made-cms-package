<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Http\Cookies\ThemeCookie;

it('logs the editor out and tells the launcher what to show next', function (): void {
    config(['made-cms-package.launcher.allowed_ips' => ['203.0.113.0/24']]);
    $editor = Editor::factory()->create();
    $tokenBefore = session()->token();

    $this->actingAs($editor, 'made-cms')
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
        ->postJson('made-cms/logout')
        ->assertOk()
        ->assertJsonPath('view', 'tile')
        ->assertJsonPath('csrf_token', session()->token());

    expect(auth('made-cms')->check())->toBeFalse()
        ->and(session()->token())->not->toBe($tokenBefore);
});

it('hides the launcher after logging out from an unknown ip address', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->postJson('made-cms/logout')
        ->assertJsonPath('view', 'hidden');
});

it('keeps the rest of the session, such as a login to the host site', function (): void {
    session(['host-cart' => ['item']]);

    $this->actingAs(Editor::factory()->create(), 'made-cms')->postJson('made-cms/logout')->assertOk();

    expect(session('host-cart'))->toBe(['item']);
});

it('also works without javascript and goes back to the page', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->from('/over-ons')
        ->post('made-cms/logout')
        ->assertRedirect('/over-ons');

    expect(auth('made-cms')->check())->toBeFalse();
});

it('answers a guest without an error', function (): void {
    $this->postJson('made-cms/logout')->assertOk()->assertJsonPath('view', 'hidden');
});

it('leaves this browser the theme of the account, so the login follows it', function (): void {
    $this->actingAs(Editor::factory()->withTheme(Theme::Dark)->create(), 'made-cms')
        ->withCookie(ThemeCookie::NAME, 'light')
        ->postJson('made-cms/logout')
        ->assertOk()
        ->assertCookie(ThemeCookie::NAME, 'dark');
});

it('leaves the cookie of a guest as it is', function (): void {
    $this->postJson('made-cms/logout')->assertOk()->assertCookieMissing(ThemeCookie::NAME);
});
