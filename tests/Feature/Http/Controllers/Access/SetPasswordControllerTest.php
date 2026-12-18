<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\AccountChangedNotification;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;

const PASSWORD_WINDOW = '/made-cms/account?venster=wachtwoord#made-cms-inloggen';
const NEW_PASSWORD = 'een zin van een paar woorden';

beforeEach(function (): void {
    Notification::fake();
});

it('sets a first password, back at the card Inloggen, which says it once', function (Role $role): void {
    $editor = Editor::factory()->withRoles($role)->withoutPassword()->create(['email' => 'redacteur@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 5))
        ->put('made-cms/account/password', ['password' => NEW_PASSWORD])
        ->assertRedirect('/made-cms/account#made-cms-inloggen');

    expect(Hash::check(NEW_PASSWORD, (string) $editor->fresh()?->password))->toBeTrue();

    Notification::assertSentOnDemand(AccountChangedNotification::class, fn (AccountChangedNotification $notification): bool => $notification->change === AccountChange::PasswordSet);

    $this->get('made-cms/account')
        ->assertSee('Je wachtwoord is ingesteld en andere apparaten zijn uitgelogd. Er is een mail onderweg naar redacteur@example.org.');

    $this->get('made-cms/account')->assertDontSee('Je wachtwoord is ingesteld en');
})->with(Role::cases());

it('changes the password and says so', function (): void {
    $editor = Editor::factory()->create(['email' => 'redacteur@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession())
        ->put('made-cms/account/password', ['password' => NEW_PASSWORD]);

    expect(Hash::check(NEW_PASSWORD, (string) $editor->fresh()?->password))->toBeTrue();

    $this->get('made-cms/account')
        ->assertSee('Je wachtwoord is gewijzigd en andere apparaten zijn uitgelogd. Er is een mail onderweg naar redacteur@example.org.');
});

it('keeps this device logged in and confirmed after the change', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 10))
        ->put('made-cms/account/password', ['password' => NEW_PASSWORD])
        ->assertSessionHas('made-cms-package.editor.verified_at', now()->getTimestamp())
        ->assertSessionHas('made-cms-package.editor.started_at', now()->getTimestamp());

    $this->get('made-cms/account')->assertOk()->assertSee('Je wachtwoord is gewijzigd');
});

it('gives a remembered device a new remember cookie, as the old one stopped working', function (): void {
    $editor = Editor::factory()->create();
    [$name, $value] = rememberCookieOf($editor);

    $this->actingAs($editor, 'made-cms')
        ->withCookie($name, $value)
        ->withSession(confirmedSession())
        ->put('made-cms/account/password', ['password' => NEW_PASSWORD])
        ->assertCookie($name);

    expect($editor->fresh()?->getRememberToken())->not->toBe(explode('|', $value)[1]);
});

it('asks first to confirm when the login is older than 15 minutes, and changes nothing', function (?int $minutesAgo): void {
    $editor = Editor::factory()->create();

    $this->actingAs($editor, 'made-cms')
        ->withSession($minutesAgo === null ? [] : confirmedSession($minutesAgo))
        ->put('made-cms/account/password', ['password' => NEW_PASSWORD])
        ->assertRedirect('/made-cms/account?venster=bevestigen&voor=wachtwoord#made-cms-inloggen');

    expect(Hash::check(EditorFactory::PASSWORD, (string) $editor->fresh()?->password))->toBeTrue();

    Notification::assertNothingSent();
})->with(['never confirmed' => [null], 'sixteen minutes ago' => [16]]);

it('refuses a password that misses a requirement, with a cross at that requirement', function (string $password, string $message, string $missed): void {
    $editor = Editor::factory()->create(['name' => 'Sanne de Vries', 'email' => 'redacteur@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession())
        ->put('made-cms/account/password', ['password' => $password])
        ->assertRedirect(PASSWORD_WINDOW)
        ->assertSessionHasErrors(['password' => $message]);

    expect(Hash::check(EditorFactory::PASSWORD, (string) $editor->fresh()?->password))->toBeTrue();

    $this->get('made-cms/account?venster=wachtwoord')
        ->assertSee('<li class="eis mis" data-requirement="'.$missed.'">', false)
        ->assertSee('<p class="veld-fout" id="made-cms-password-fout">'.$message.'</p>', false);
})->with([
    'too short' => ['elf tekens!', 'Je wachtwoord is te kort: minstens 12 tekens.', 'minimum_length'],
    'the name' => ['Sanne de Vries', 'Je wachtwoord mag niet je naam of e-mailadres zijn.', 'not_name_or_email'],
    'the address' => ['Redacteur@Example.org', 'Je wachtwoord mag niet je naam of e-mailadres zijn.', 'not_name_or_email'],
]);

it('refuses a password from a known data breach', function (): void {
    config(['made-cms-package.passwords.uncompromised' => true]);
    $hash = strtoupper(sha1(NEW_PASSWORD));
    Http::fake(['api.pwnedpasswords.com/range/'.substr($hash, 0, 5) => Http::response(substr($hash, 5).":42\r\n")]);

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->put('made-cms/account/password', ['password' => NEW_PASSWORD])
        ->assertSessionHasErrors(['password' => 'Dit wachtwoord staat in een bekend datalek. Kies iets wat nergens anders gebruikt is; een zin van een paar woorden werkt goed.']);

    $this->get('made-cms/account?venster=wachtwoord')
        ->assertSee('<li class="eis ok" data-requirement="minimum_length">', false)
        ->assertSee('<li class="eis mis" data-requirement="not_breached">', false);
});

it('refuses an empty password without marking a requirement', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->put('made-cms/account/password', ['password' => ''])
        ->assertSessionHasErrors(['password' => 'Vul een wachtwoord in.']);

    $this->get('made-cms/account?venster=wachtwoord')
        ->assertSee('<li class="eis" data-requirement="minimum_length">', false)
        ->assertDontSee('eis mis', false);
});

it('never sends the password back to the form', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->put('made-cms/account/password', ['password' => 'kort'])
        ->assertSessionMissing('_old_input.password');
});

it('sends a guest to the login', function (): void {
    $this->put('made-cms/account/password', ['password' => NEW_PASSWORD])
        ->assertRedirect(route('made-cms-package.login'));
});
