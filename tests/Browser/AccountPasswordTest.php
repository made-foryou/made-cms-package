<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\ConfirmationCodeNotification;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    useReleaseNotes([]);
    Notification::fake();

    $this->editor = Editor::factory()->create(['name' => 'Sam de Vries', 'email' => 'redacteur@example.com']);
    $this->actingAs($this->editor, 'made-cms');
});

it('asks first whether it is you, refuses a password with a cross at its requirement and then changes it', function (): void {
    $screen = visit('/made-cms/account')->resize(1280, 800);

    $screen->click('a.inlogrij-knop[href*="venster=wachtwoord#"]')
        ->assertSee('Bevestig dat jij het bent')
        ->assertSee('Daarna hoef je dit 15 minuten niet opnieuw te doen.')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('#made-cms-account-dialoog').matches(':modal')"))->toBeTrue()
        ->and($screen->script('() => document.activeElement.id'))->toBe('made-cms-password');

    $screen->type('#made-cms-password', EditorFactory::PASSWORD)
        ->click('#made-cms-account-dialoog button.knop')
        ->assertSee('Nieuw wachtwoord')
        ->assertSee('Andere apparaten worden uitgelogd; dit apparaat blijft ingelogd.');

    $screen->type('#made-cms-password', 'Sam de Vries')
        ->click('#made-cms-account-dialoog button.knop')
        ->assertSeeIn('#made-cms-password-fout', 'Je wachtwoord mag niet je naam of e-mailadres zijn.')
        ->assertVisible('li.eis.mis[data-requirement="not_name_or_email"]')
        ->assertVisible('li.eis.ok[data-requirement="minimum_length"]');

    $screen->type('#made-cms-password', 'een zin van een paar woorden')
        ->click('#made-cms-account-dialoog button.knop')
        ->assertPathIs('/made-cms/account')
        ->assertSeeIn('#made-cms-inloggen .accountmelding', 'Je wachtwoord is gewijzigd en andere apparaten zijn uitgelogd.')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('#made-cms-account-dialoog')"))->toBeNull()
        ->and(Hash::check('een zin van een paar woorden', (string) $this->editor->refresh()->password))->toBeTrue();
});

it('confirms with a code by mail instead of the password', function (): void {
    $screen = visit('/made-cms/account?venster=wachtwoord')->resize(1280, 800);

    $screen->click('Liever een code per mail')
        ->assertSee('We hebben een code gestuurd naar redacteur@example.com. Werkt 10 minuten.');

    $code = null;
    Notification::assertSentOnDemand(ConfirmationCodeNotification::class, function (ConfirmationCodeNotification $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    expect($screen->script('() => document.activeElement.id'))->toBe('made-cms-code');

    $screen->type('#made-cms-code', (string) $code)
        ->click('#made-cms-account-dialoog button.knop')
        ->assertSee('Nieuw wachtwoord')
        ->assertDontSee('Bevestig dat jij het bent')
        ->assertNoJavaScriptErrors();
});

it('closes a window with Escape and with Annuleren, and keeps the page', function (): void {
    $screen = visit('/made-cms/account?venster=wachtwoord')->resize(1280, 800);

    $screen->assertSee('Bevestig dat jij het bent')
        ->keys('#made-cms-account-dialoog', 'Escape')
        ->assertPathIs('/made-cms/account')
        ->assertDontSee('Bevestig dat jij het bent');

    $screen->click('a.inlogrij-knop[href*="venster=wachtwoord#"]')
        ->assertSee('Bevestig dat jij het bent')
        ->click('#made-cms-account-dialoog a.tekstlink')
        ->assertPathIs('/made-cms/account')
        ->assertDontSee('Bevestig dat jij het bent')
        ->assertNoJavaScriptErrors();
});

it('removes the password from its window, keeps this device logged in and says how to log in from now on', function (): void {
    $screen = visit('/made-cms/account?venster=bevestigen&voor=wachtwoord')->resize(1280, 800);

    $screen->type('#made-cms-password', EditorFactory::PASSWORD)
        ->click('#made-cms-account-dialoog button.knop')
        ->click('Wachtwoord verwijderen')
        ->assertSee('Wachtwoord verwijderen?')
        ->assertSee('Andere apparaten waar je bent ingelogd, worden uitgelogd. Dit apparaat blijft ingelogd.')
        ->assertNoJavaScriptErrors();

    expect($screen->script('() => document.activeElement.textContent.trim()'))->toBe('Nee, laten staan');

    $screen->click('#made-cms-account-dialoog button.knop')
        ->assertPathIs('/made-cms/account')
        ->assertSeeIn('#made-cms-inloggen .accountmelding', 'Je wachtwoord is verwijderd. Je logt voortaan in met een code per mail; andere apparaten zijn uitgelogd.')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('#made-cms-account-dialoog')"))->toBeNull()
        ->and($this->editor->refresh()->password)->toBeNull();
});
