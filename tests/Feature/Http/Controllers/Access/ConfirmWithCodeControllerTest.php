<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\ConfirmationCode;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\ConfirmationCodeNotification;

const CODE_FOR_PASSWORD = '/made-cms/account?venster=bevestigen&voor=wachtwoord&met=code#made-cms-inloggen';

beforeEach(function (): void {
    Notification::fake();
});

/**
 * Asks for a code in this browser and gives the one that was mailed.
 */
function mailedConfirmationCode(): string
{
    test()->post('made-cms/account/confirm/code', ['voor' => 'wachtwoord'])->assertRedirect(CODE_FOR_PASSWORD);

    $code = null;
    Notification::assertSentOnDemand(ConfirmationCodeNotification::class, function (ConfirmationCodeNotification $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    return (string) $code;
}

it('mails a code to the editor and shows its field', function (Role $role): void {
    $editor = Editor::factory()->withRoles($role)->withoutPassword()->create(['email' => 'redacteur@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->post('made-cms/account/confirm/code', ['voor' => 'wachtwoord'])
        ->assertRedirect(CODE_FOR_PASSWORD);

    Notification::assertSentOnDemand(ConfirmationCodeNotification::class, fn (ConfirmationCodeNotification $notification, array $channels, object $notifiable): bool => $notifiable->routes['mail'] === 'redacteur@example.org');

    expect(ConfirmationCode::query()->where('editor_id', $editor->id)->count())->toBe(1);
})->with(Role::cases());

it('confirms with the code from the mail and opens the window it was asked for', function (): void {
    $this->actingAs(Editor::factory()->withoutPassword()->create(), 'made-cms');
    $code = mailedConfirmationCode();

    $this->post('made-cms/account/confirm/code/verify', ['code' => substr($code, 0, 3).' '.substr($code, 3), 'voor' => 'wachtwoord'])
        ->assertRedirect('/made-cms/account?venster=wachtwoord#made-cms-inloggen')
        ->assertSessionHas('made-cms-package.editor.verified_at', now()->getTimestamp());
});

it('refuses a wrong or missing code at its field', function (string $code, string $message): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms');
    mailedConfirmationCode();

    $this->post('made-cms/account/confirm/code/verify', ['code' => $code, 'voor' => 'wachtwoord'])
        ->assertRedirect(CODE_FOR_PASSWORD)
        ->assertSessionHasErrors(['code' => $message])
        ->assertSessionMissing('made-cms-package.editor.verified_at');
})->with([
    'wrong' => ['000000', 'Deze code klopt niet of werkt niet meer. Stuur een nieuwe code als het niet lukt.'],
    'missing' => ['', 'Vul de code uit je mail in.'],
]);

it('never confirms a browser with the code another browser asked for', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms');
    $code = mailedConfirmationCode();

    $this->withSession(['made-cms-package.editor.binding' => 'een-andere-browser'])
        ->post('made-cms/account/confirm/code/verify', ['code' => $code, 'voor' => 'wachtwoord'])
        ->assertSessionHasErrors('code')
        ->assertSessionMissing('made-cms-package.editor.verified_at');
});

it('says to wait after asking for too many codes, in the window', function (): void {
    $this->freezeTime();
    $this->actingAs(Editor::factory()->create(), 'made-cms');

    foreach (range(1, 3) as $request) {
        $this->post('made-cms/account/confirm/code', ['voor' => 'wachtwoord'])->assertSessionHasNoErrors();
    }

    $this->post('made-cms/account/confirm/code', ['voor' => 'wachtwoord'])
        ->assertRedirect(CODE_FOR_PASSWORD)
        ->assertSessionHasErrors(['code' => 'Even rustig aan. Probeer het over 10 minuten opnieuw.']);

    Notification::assertSentOnDemandTimes(ConfirmationCodeNotification::class, 3);
});

it('sends a guest to the login', function (string $path): void {
    $this->post($path, ['code' => '123456'])->assertRedirect(route('made-cms-package.login'));

    Notification::assertNothingSent();
})->with(['made-cms/account/confirm/code', 'made-cms/account/confirm/code/verify']);
