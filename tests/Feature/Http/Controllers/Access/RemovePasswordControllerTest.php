<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\AccountChangedNotification;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;

beforeEach(function (): void {
    Notification::fake();
});

it('removes the password, back at the card Inloggen, which says it once', function (Role $role): void {
    $editor = Editor::factory()->withRoles($role)->create(['email' => 'redacteur@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 5))
        ->delete('made-cms/account/password')
        ->assertRedirect('/made-cms/account#made-cms-inloggen');

    expect($editor->fresh()?->password)->toBeNull();

    Notification::assertSentOnDemand(AccountChangedNotification::class, fn (AccountChangedNotification $notification): bool => $notification->change === AccountChange::PasswordRemoved);

    // The guard holds the model of before; a next request reads the editor again.
    $this->actingAs($editor->fresh() ?? $editor, 'made-cms')
        ->get('made-cms/account')
        ->assertSee('Je wachtwoord is verwijderd. Je logt voortaan in met een code per mail; andere apparaten zijn uitgelogd. Er is een mail onderweg naar redacteur@example.org.')
        ->assertSee('Niet ingesteld.');

    $this->get('made-cms/account')->assertDontSee('Je wachtwoord is verwijderd.');
})->with(Role::cases());

it('says two factor went off with it', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create(['email' => 'redacteur@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession())
        ->delete('made-cms/account/password');

    expect($editor->fresh()?->two_factor_confirmed_at)->toBeNull();

    Notification::assertSentOnDemand(AccountChangedNotification::class, fn (AccountChangedNotification $notification): bool => $notification->change === AccountChange::PasswordAndTwoFactorRemoved);

    $this->get('made-cms/account')
        ->assertSee('Je wachtwoord is verwijderd en tweestapsverificatie staat uit. Je logt voortaan in met een code per mail; andere apparaten zijn uitgelogd. Er is een mail onderweg naar redacteur@example.org.');
});

it('keeps this device logged in and confirmed after the removal', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 10))
        ->delete('made-cms/account/password')
        ->assertSessionHas('made-cms-package.editor.verified_at', now()->getTimestamp())
        ->assertSessionHas('made-cms-package.editor.started_at', now()->getTimestamp());

    $this->get('made-cms/account')->assertOk()->assertSee('Je wachtwoord is verwijderd.');
});

it('gives a remembered device a new remember cookie, as the old one stopped working', function (): void {
    $editor = Editor::factory()->create();
    [$name, $value] = rememberCookieOf($editor);

    $this->actingAs($editor, 'made-cms')
        ->withCookie($name, $value)
        ->withSession(confirmedSession())
        ->delete('made-cms/account/password')
        ->assertCookie($name);

    expect($editor->fresh()?->getRememberToken())->not->toBe(explode('|', $value)[1]);
});

it('asks first to confirm when the login is older than 15 minutes, and removes nothing', function (?int $minutesAgo): void {
    $editor = Editor::factory()->create();

    $this->actingAs($editor, 'made-cms')
        ->withSession($minutesAgo === null ? [] : confirmedSession($minutesAgo))
        ->delete('made-cms/account/password')
        ->assertRedirect('/made-cms/account?venster=bevestigen&voor=wachtwoord-verwijderen#made-cms-inloggen');

    expect(Hash::check(EditorFactory::PASSWORD, (string) $editor->fresh()?->password))->toBeTrue();

    Notification::assertNothingSent();
})->with(['never confirmed' => [null], 'sixteen minutes ago' => [16]]);

it('goes back to the card Inloggen without a notice or a mail when there is no password to remove', function (): void {
    $editor = Editor::factory()->withoutPassword()->create(['remember_token' => 'remembered-elsewhere']);

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession())
        ->delete('made-cms/account/password')
        ->assertRedirect('/made-cms/account#made-cms-inloggen')
        ->assertSessionMissing('made-cms-package.account.login_notice');

    expect($editor->fresh()?->remember_token)->toBe('remembered-elsewhere');

    Notification::assertNothingSent();
});

it('lets no guest remove a password', function (): void {
    $editor = Editor::factory()->create();

    $this->delete('made-cms/account/password')->assertRedirect();

    expect(Hash::check(EditorFactory::PASSWORD, (string) $editor->fresh()?->password))->toBeTrue();
});
