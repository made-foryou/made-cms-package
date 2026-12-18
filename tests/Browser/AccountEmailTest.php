<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Access\Notifications\EmailChangeCodeNotification;
use Made\CmsPackage\Access\Notifications\EmailChangedNotification;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;
use Made\CmsPackage\Database\Factories\Access\EmailChangeFactory;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    useReleaseNotes([]);
    Notification::fake();
});

it('changes the address with the code from the mail on the new one, and then says until when it stays', function (): void {
    $editor = Editor::factory()->create(['name' => 'Sam de Vries', 'email' => 'redacteur@example.com']);
    $this->actingAs($editor, 'made-cms');

    $screen = visit('/made-cms/account')->resize(1280, 800);

    $screen->assertSeeIn('#made-cms-e-mailadres', 'Het nieuwe adres krijgt eerst een code')
        ->click('#made-cms-e-mailadres .accountadres-knop')
        ->assertSee('Bevestig dat jij het bent')
        ->assertSee('je wilt je e-mailadres wijzigen');

    $screen->type('#made-cms-password', EditorFactory::PASSWORD)
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertSee('Welk adres wordt het?')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('#made-cms-account-dialoog').matches(':modal')"))->toBeTrue()
        ->and($screen->script('() => document.activeElement.id'))->toBe('made-cms-email');

    $screen->type('#made-cms-email', 'nieuw@example.com')
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertSee('Kijk in je nieuwe mailbox')
        ->assertSee('Code gestuurd naar nieuw@example.com.');

    $code = null;
    Notification::assertSentOnDemand(EmailChangeCodeNotification::class, function (EmailChangeCodeNotification $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    expect($screen->script('() => document.activeElement.id'))->toBe('made-cms-code');

    $screen->type('#made-cms-code', '000000')
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertSeeIn('#made-cms-code-fout', 'Deze code klopt niet of werkt niet meer.');

    expect($editor->refresh()->email)->toBe('redacteur@example.com');

    $screen->type('#made-cms-code', (string) $code)
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertSee('Je e-mailadres is gewijzigd')
        ->assertSee('Je oude adres, redacteur@example.com, kreeg een berichtje.')
        ->assertNoJavaScriptErrors();

    expect($editor->refresh()->email)->toBe('nieuw@example.com');

    Notification::assertSentOnDemand(EmailChangedNotification::class, fn (EmailChangedNotification $notification, array $channels, object $notifiable): bool => $notifiable->routes['mail'] === 'redacteur@example.com');

    useStoredEditor($editor);

    $screen->click('#made-cms-account-dialoog .knop')
        ->assertPathIs('/made-cms/account')
        ->assertSeeIn('#made-cms-e-mailadres', 'nieuw@example.com')
        ->assertSeeIn('#made-cms-e-mailadres', 'Je hebt je adres net gewijzigd.')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('#made-cms-account-dialoog')"))->toBeNull()
        ->and($screen->script("() => document.querySelector('#made-cms-e-mailadres .accountadres-knop').disabled"))->toBeTrue();
});

it('puts the old address back from the link in the mail, once', function (): void {
    $editor = Editor::factory()->create(['email' => 'nieuw@example.com']);
    EmailChange::factory()->confirmed()->create(['editor_id' => $editor->id, 'email' => 'nieuw@example.com', 'previous_email' => 'redacteur@example.com']);

    $screen = visit('/made-cms/email/undo/'.EmailChangeFactory::UNDO_TOKEN)
        ->assertSee('Was jij dit niet?')
        ->assertSee('Iemand zette het e-mailadres van je account om naar nieuw@example.com.')
        ->assertNoJavaScriptErrors();

    expect($editor->refresh()->email)->toBe('nieuw@example.com');

    $screen->click('Zet mijn account terug')
        ->assertSee('Je account is teruggezet.')
        ->assertSee('Je logt in met een code op redacteur@example.com.')
        ->assertNoJavaScriptErrors();

    expect($editor->refresh()->email)->toBe('redacteur@example.com')
        ->and($editor->password)->toBeNull();

    $screen->navigate('/made-cms/email/undo/'.EmailChangeFactory::UNDO_TOKEN)
        ->assertSee('Deze link is verlopen of al gebruikt.');
});
