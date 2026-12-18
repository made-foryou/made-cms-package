<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;
use PragmaRX\Google2FA\Google2FA;

const CONFIRM_FOR_PASSWORD = '/made-cms/account?venster=bevestigen&voor=wachtwoord#made-cms-inloggen';

it('confirms with the password and opens the window it was asked for', function (Role $role): void {
    $editor = Editor::factory()->withRoles($role)->create();

    $this->actingAs($editor, 'made-cms')
        ->post('made-cms/account/confirm/password', ['password' => EditorFactory::PASSWORD, 'voor' => 'wachtwoord'])
        ->assertRedirect('/made-cms/account?venster=wachtwoord#made-cms-inloggen')
        ->assertSessionHas('made-cms-package.editor.verified_at', now()->getTimestamp());

    $this->get('made-cms/account?venster=wachtwoord')
        ->assertSee('Nieuw wachtwoord')
        ->assertDontSee('Bevestig dat jij het bent');
})->with(Role::cases());

it('goes back to the card Inloggen without a window to open, also for a window it does not know', function (?string $for): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->post('made-cms/account/confirm/password', ['password' => EditorFactory::PASSWORD, 'voor' => $for])
        ->assertRedirect('/made-cms/account#made-cms-inloggen');
})->with(['none' => [null], 'unknown' => ['iets-anders']]);

it('refuses a wrong or missing password in the window, without confirming', function (string $password, string $message): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->post('made-cms/account/confirm/password', ['password' => $password, 'voor' => 'wachtwoord'])
        ->assertRedirect(CONFIRM_FOR_PASSWORD)
        ->assertSessionHasErrors(['password' => $message])
        ->assertSessionMissing('made-cms-package.editor.verified_at');
})->with([
    'wrong' => ['niet-het-goede-wachtwoord', 'Dit wachtwoord klopt niet.'],
    'missing' => ['', 'Vul je wachtwoord in.'],
]);

it('refuses an editor without a password, who confirms with a code by mail', function (): void {
    $this->actingAs(Editor::factory()->withoutPassword()->create(), 'made-cms')
        ->post('made-cms/account/confirm/password', ['password' => 'een poging zonder wachtwoord', 'voor' => 'wachtwoord'])
        ->assertSessionHasErrors(['password' => 'Dit wachtwoord klopt niet.'])
        ->assertSessionMissing('made-cms-package.editor.verified_at');
});

it('asks for the code from the app as well when two factor is on', function (string $code, string $message): void {
    $this->actingAs(Editor::factory()->withTwoFactor()->create(), 'made-cms')
        ->post('made-cms/account/confirm/password', ['password' => EditorFactory::PASSWORD, 'code' => $code, 'voor' => 'wachtwoord'])
        ->assertRedirect(CONFIRM_FOR_PASSWORD)
        ->assertSessionHasErrors(['code' => $message])
        ->assertSessionMissing('made-cms-package.editor.verified_at');
})->with([
    'missing' => ['', 'Vul de code uit je app in, of een herstelcode.'],
    'wrong' => ['000000', 'Deze code klopt niet. Typ de code die je app nu toont, of een herstelcode.'],
]);

it('confirms with the password and the code from the app, also typed with a space', function (): void {
    $code = (new Google2FA)->getCurrentOtp(EditorFactory::TWO_FACTOR_SECRET);

    $this->actingAs(Editor::factory()->withTwoFactor()->create(), 'made-cms')
        ->post('made-cms/account/confirm/password', ['password' => EditorFactory::PASSWORD, 'code' => substr($code, 0, 3).' '.substr($code, 3), 'voor' => 'wachtwoord'])
        ->assertRedirect('/made-cms/account?venster=wachtwoord#made-cms-inloggen')
        ->assertSessionHas('made-cms-package.editor.verified_at');
});

it('confirms with a recovery code instead of the code from the app, which it uses up', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();
    $recoveryCode = EditorFactory::RECOVERY_CODES[0];

    $this->actingAs($editor, 'made-cms')
        ->post('made-cms/account/confirm/password', ['password' => EditorFactory::PASSWORD, 'code' => $recoveryCode, 'voor' => 'wachtwoord'])
        ->assertSessionHas('made-cms-package.editor.verified_at');

    $this->withSession(['made-cms-package.editor.verified_at' => null])
        ->post('made-cms/account/confirm/password', ['password' => EditorFactory::PASSWORD, 'code' => $recoveryCode, 'voor' => 'wachtwoord'])
        ->assertSessionHasErrors('code');
});

it('says to wait after too many tries, in the window', function (): void {
    $this->freezeTime();
    $this->actingAs(Editor::factory()->create(), 'made-cms');

    foreach (range(1, 5) as $try) {
        $this->post('made-cms/account/confirm/password', ['password' => 'fout', 'voor' => 'wachtwoord']);
    }

    $this->post('made-cms/account/confirm/password', ['password' => EditorFactory::PASSWORD, 'voor' => 'wachtwoord'])
        ->assertRedirect(CONFIRM_FOR_PASSWORD)
        ->assertSessionHasErrors(['password' => 'Even rustig aan. Probeer het over 60 seconden opnieuw.'])
        ->assertSessionMissing('made-cms-package.editor.verified_at');
});

it('sends a guest to the login', function (): void {
    $this->post('made-cms/account/confirm/password', ['password' => EditorFactory::PASSWORD])
        ->assertRedirect(route('made-cms-package.login'));
});
