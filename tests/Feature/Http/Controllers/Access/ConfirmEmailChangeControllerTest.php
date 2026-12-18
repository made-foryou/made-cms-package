<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Access\Notifications\EmailChangeCodeNotification;
use Made\CmsPackage\Access\Notifications\EmailChangedNotification;
use Made\CmsPackage\Database\Factories\Access\EmailChangeFactory;

const EMAIL_DONE_WINDOW = '/made-cms/account?venster=e-mailadres-klaar#made-cms-e-mailadres';

beforeEach(function (): void {
    Notification::fake();
});

/**
 * Asks for a new address in this browser and gives the code that was mailed to it.
 */
function mailedEmailChangeCode(string $email): string
{
    test()->withSession(confirmedSession())
        ->post('made-cms/account/email', ['email' => $email])
        ->assertRedirect('/made-cms/account?venster=e-mailadres-code#made-cms-e-mailadres');

    $code = null;
    Notification::assertSentOnDemand(EmailChangeCodeNotification::class, function (EmailChangeCodeNotification $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    return (string) $code;
}

/**
 * A request of the editor in the browser of the factory, waiting for its code.
 */
function waitingEmailChange(Editor $editor, string $email = 'nieuw@example.org'): EmailChange
{
    test()->withSession(['made-cms-package.editor.binding' => EmailChangeFactory::BINDING]);

    return EmailChange::factory()->create(['editor_id' => $editor->id, 'email' => $email, 'previous_email' => $editor->email]);
}

it('changes the address with the code from the mail and shows once what happened', function (): void {
    $editor = Editor::factory()->create(['email' => 'oud@example.org']);
    $this->actingAs($editor, 'made-cms');
    $code = mailedEmailChangeCode('nieuw@example.org');

    $this->post('made-cms/account/email/verify', ['code' => substr($code, 0, 3).' '.substr($code, 3)])
        ->assertRedirect(EMAIL_DONE_WINDOW);

    expect($editor->fresh()?->email)->toBe('nieuw@example.org');

    Notification::assertSentOnDemand(EmailChangedNotification::class, fn (EmailChangedNotification $notification, array $channels, object $notifiable): bool => $notifiable->routes['mail'] === 'oud@example.org');

    $this->actingAs($editor->fresh() ?? $editor, 'made-cms')
        ->get('made-cms/account?venster=e-mailadres-klaar')
        ->assertOk()
        ->assertSee('data-close="/made-cms/account#made-cms-e-mailadres"', false)
        ->assertSeeInOrder([
            'E-mailadres · klaar',
            'Je e-mailadres is gewijzigd',
            'Vanaf nu is dit het adres waarmee je inlogt.',
            'Je logt voortaan in met',
            'nieuw@example.org',
            'daar komen ook je inlogcodes.',
            'Je oude adres, oud@example.org, kreeg een berichtje. Was jij dit niet? Daar staat in wat je dan doet.',
            'Klaar',
        ], false);

    $this->get('made-cms/account?venster=e-mailadres-klaar')
        ->assertDontSee('id="made-cms-account-dialoog"', false)
        ->assertSee('Je hebt je adres net gewijzigd.');
});

it('keeps the editor logged in on this device', function (): void {
    $editor = Editor::factory()->create();
    waitingEmailChange($editor);

    $this->actingAs($editor, 'made-cms')
        ->post('made-cms/account/email/verify', ['code' => EmailChangeFactory::CODE])
        ->assertRedirect(EMAIL_DONE_WINDOW);

    $this->assertAuthenticatedAs($editor, 'made-cms');
});

it('takes the code without asking again whether it is you', function (): void {
    $editor = Editor::factory()->create();
    waitingEmailChange($editor);

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 30))
        ->post('made-cms/account/email/verify', ['code' => EmailChangeFactory::CODE])
        ->assertRedirect(EMAIL_DONE_WINDOW);

    expect($editor->fresh()?->email)->toBe('nieuw@example.org');
});

it('refuses a wrong or missing code at its field', function (mixed $code, string $message): void {
    $editor = Editor::factory()->create(['email' => 'oud@example.org']);
    waitingEmailChange($editor);

    $this->actingAs($editor, 'made-cms')
        ->post('made-cms/account/email/verify', ['code' => $code])
        ->assertRedirect('/made-cms/account?venster=e-mailadres-code#made-cms-e-mailadres')
        ->assertSessionHasErrors(['code' => $message]);

    expect($editor->fresh()?->email)->toBe('oud@example.org');
})->with([
    'wrong' => ['000000', 'Deze code klopt niet of werkt niet meer. Vraag een nieuwe aan als het niet lukt.'],
    'missing' => ['', 'Vul de code uit de mail op het nieuwe adres in.'],
    'a list' => [['246810'], 'Vul de code uit de mail op het nieuwe adres in.'],
]);

it('never changes the address with the code another browser asked for', function (): void {
    $editor = Editor::factory()->create(['email' => 'oud@example.org']);
    waitingEmailChange($editor);

    $this->actingAs($editor, 'made-cms')
        ->withSession(['made-cms-package.editor.binding' => 'een-andere-browser'])
        ->post('made-cms/account/email/verify', ['code' => EmailChangeFactory::CODE])
        ->assertSessionHasErrors('code');

    expect($editor->fresh()?->email)->toBe('oud@example.org');
});

it('offers a new address once the code no longer works', function (): void {
    $editor = Editor::factory()->create();
    waitingEmailChange($editor)->update(['expires_at' => now()->subMinute()]);

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession())
        ->post('made-cms/account/email/verify', ['code' => EmailChangeFactory::CODE])
        ->assertRedirect('/made-cms/account?venster=e-mailadres-code#made-cms-e-mailadres');

    $this->get('made-cms/account?venster=e-mailadres-code')
        ->assertSeeInOrder([
            'Welk adres wordt het?',
            'Deze code klopt niet of werkt niet meer. Vraag een nieuwe aan als het niet lukt.',
            'Nieuw e-mailadres',
        ])
        ->assertDontSee('Kijk in je nieuwe mailbox');
});

it('says so when the address got an account while the code was on its way', function (): void {
    $editor = Editor::factory()->create(['email' => 'oud@example.org']);
    waitingEmailChange($editor, 'nieuw@example.org');
    Editor::factory()->create(['email' => 'nieuw@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->post('made-cms/account/email/verify', ['code' => EmailChangeFactory::CODE])
        ->assertRedirect('/made-cms/account?venster=e-mailadres#made-cms-e-mailadres')
        ->assertSessionHasErrors(['email' => 'Dit adres hoort intussen bij een ander account. Kies een ander adres.']);

    expect($editor->fresh()?->email)->toBe('oud@example.org');
});

it('says to wait after too many tries, in the window', function (): void {
    $this->freezeTime();
    $editor = Editor::factory()->create();
    waitingEmailChange($editor);
    $this->actingAs($editor, 'made-cms');

    foreach (range(1, 5) as $try) {
        $this->post('made-cms/account/email/verify', ['code' => '000000']);
    }

    $this->post('made-cms/account/email/verify', ['code' => EmailChangeFactory::CODE])
        ->assertRedirect('/made-cms/account?venster=e-mailadres-code#made-cms-e-mailadres')
        ->assertSessionHasErrors(['code' => 'Even rustig aan. Probeer het over 60 seconden opnieuw.']);
});

it('sends a guest to the login', function (): void {
    $this->post('made-cms/account/email/verify', ['code' => EmailChangeFactory::CODE])
        ->assertRedirect(route('made-cms-package.login'));
});
