<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Access\Notifications\EmailChangeCodeNotification;
use Made\CmsPackage\Database\Factories\Access\EmailChangeFactory;

const EMAIL_CODE_WINDOW = '/made-cms/account?venster=e-mailadres-code#made-cms-e-mailadres';
const EMAIL_WINDOW = '/made-cms/account?venster=e-mailadres#made-cms-e-mailadres';

beforeEach(function (): void {
    Notification::fake();
});

it('is named for the window of a new address', function (): void {
    expect(route('made-cms-package.account.email', absolute: false))->toBe('/made-cms/account/email')
        ->and(route('made-cms-package.account.email.verify', absolute: false))->toBe('/made-cms/account/email/verify');
});

it('mails a code to the new address and opens the window of the code', function (Role $role): void {
    $editor = Editor::factory()->withRoles($role)->create(['email' => 'oud@example.org']);

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession())
        ->post('made-cms/account/email', ['email' => ' Nieuw@Example.org '])
        ->assertRedirect(EMAIL_CODE_WINDOW);

    Notification::assertSentOnDemandTimes(EmailChangeCodeNotification::class, 1);
    Notification::assertSentOnDemand(EmailChangeCodeNotification::class, fn (EmailChangeCodeNotification $notification, array $channels, object $notifiable): bool => $notifiable->routes['mail'] === 'nieuw@example.org');

    expect(EmailChange::query()->where('editor_id', $editor->id)->pluck('email')->all())->toBe(['nieuw@example.org'])
        ->and($editor->fresh()?->email)->toBe('oud@example.org');
})->with(Role::cases());

it('answers the same for an address that has an account, without mailing it', function (): void {
    Editor::factory()->create(['email' => 'bezet@example.org']);
    $editor = Editor::factory()->create();

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession())
        ->post('made-cms/account/email', ['email' => 'bezet@example.org'])
        ->assertRedirect(EMAIL_CODE_WINDOW)
        ->assertSessionHasNoErrors();

    Notification::assertNothingSent();

    $this->get('made-cms/account?venster=e-mailadres-code')
        ->assertSee('Kijk in je nieuwe mailbox')
        ->assertSee('bezet@example.org');
});

it('asks first to confirm when the login is older than 15 minutes', function (): void {
    $editor = Editor::factory()->create();

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession(minutesAgo: 16))
        ->post('made-cms/account/email', ['email' => 'nieuw@example.org'])
        ->assertRedirect('/made-cms/account?venster=bevestigen&voor=e-mailadres#made-cms-e-mailadres');

    Notification::assertNothingSent();

    expect(EmailChange::query()->count())->toBe(0);
});

it('refuses what is not an address at its field', function (mixed $email, string $message): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->post('made-cms/account/email', ['email' => $email])
        ->assertRedirect(EMAIL_WINDOW)
        ->assertSessionHasErrors(['email' => $message]);

    expect(EmailChange::query()->count())->toBe(0);
})->with([
    'nothing' => ['', 'Vul het nieuwe e-mailadres in.'],
    'no address' => ['geen-adres', 'Dat lijkt geen e-mailadres. Staat er een @ in?'],
    'too long' => [str_repeat('a', 250).'@example.org', 'Dat lijkt geen e-mailadres. Staat er een @ in?'],
    'a list' => [['nieuw@example.org'], 'Dat lijkt geen e-mailadres. Staat er een @ in?'],
]);

it('refuses the address the editor has already', function (): void {
    $this->actingAs(Editor::factory()->create(['email' => 'redacteur@example.org']), 'made-cms')
        ->withSession(confirmedSession())
        ->post('made-cms/account/email', ['email' => 'Redacteur@example.org'])
        ->assertRedirect(EMAIL_WINDOW)
        ->assertSessionHasErrors(['email' => 'Dit is al je e-mailadres.']);

    Notification::assertNothingSent();
});

it('refuses while the old address can still undo the last change', function (): void {
    $this->travelTo(now()->setDate(2026, 11, 6)->setTime(14, 2));
    $editor = Editor::factory()->create();
    EmailChange::factory()->confirmed()->create(['editor_id' => $editor->id]);

    $this->actingAs($editor, 'made-cms')
        ->withSession(confirmedSession())
        ->post('made-cms/account/email', ['email' => 'nieuw@example.org'])
        ->assertRedirect(EMAIL_WINDOW)
        ->assertSessionHasErrors(['email' => 'Je hebt je adres net gewijzigd. Opnieuw wijzigen kan vanaf morgen, 14:02.']);

    Notification::assertNothingSent();
});

it('replaces the code this browser asked for before', function (): void {
    $editor = Editor::factory()->create();
    $this->actingAs($editor, 'made-cms')->withSession([...confirmedSession(), 'made-cms-package.editor.binding' => EmailChangeFactory::BINDING]);

    $this->post('made-cms/account/email', ['email' => 'eerste@example.org']);
    $this->post('made-cms/account/email', ['email' => 'tweede@example.org']);

    expect(EmailChange::query()->ofEditor($editor->id)->pending()->pluck('email')->all())->toBe(['tweede@example.org']);
});

it('says to wait after asking too often, in the window', function (): void {
    $this->freezeTime();
    $this->actingAs(Editor::factory()->create(), 'made-cms')->withSession(confirmedSession());

    foreach (range(1, 3) as $try) {
        $this->post('made-cms/account/email', ['email' => "nieuw{$try}@example.org"])->assertRedirect(EMAIL_CODE_WINDOW);
    }

    $this->post('made-cms/account/email', ['email' => 'nieuw4@example.org'])
        ->assertRedirect(EMAIL_WINDOW)
        ->assertSessionHasErrors(['email' => 'Even rustig aan. Probeer het over 10 minuten opnieuw.']);

    Notification::assertSentOnDemandTimes(EmailChangeCodeNotification::class, 3);
});

it('mails one address only a few codes an hour, whoever asks', function (): void {
    $this->freezeTime();

    foreach (range(1, 5) as $editor) {
        $this->actingAs(Editor::factory()->create(), 'made-cms')
            ->withSession(confirmedSession())
            ->post('made-cms/account/email', ['email' => 'doelwit@example.org'])
            ->assertRedirect(EMAIL_CODE_WINDOW);
    }

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->withSession(confirmedSession())
        ->post('made-cms/account/email', ['email' => 'Doelwit@example.org'])
        ->assertRedirect(EMAIL_WINDOW)
        ->assertSessionHasErrors('email');

    Notification::assertSentOnDemandTimes(EmailChangeCodeNotification::class, 5);
});

it('sends a guest to the login', function (): void {
    $this->post('made-cms/account/email', ['email' => 'nieuw@example.org'])
        ->assertRedirect(route('made-cms-package.login'));

    expect(EmailChange::query()->count())->toBe(0);
});
