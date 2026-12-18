<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\ConfirmationCodeNotification;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    useReleaseNotes([]);
    Notification::fake();
});

/**
 * The server of the browser tests runs in this process and keeps the model actingAs() logged in across requests, while
 * the Actions write a locked copy of the row; a real request loads the editor again. This hands the server the row as
 * it is stored, before the next request.
 */
function useStoredEditor(Editor $editor): void
{
    auth(config()->string('made-cms-package.auth.guard'))->setUser($editor->fresh());
}

it('turns two factor on with a code from the app, shows the recovery codes once and is done only with the tick', function (): void {
    $editor = Editor::factory()->create(['name' => 'Sam de Vries', 'email' => 'redacteur@example.com']);
    $this->actingAs($editor, 'made-cms');

    $screen = visit('/made-cms/account')->resize(1280, 800);

    $screen->click('Aanzetten')
        ->assertSee('Bevestig dat jij het bent');

    $screen->type('#made-cms-password', EditorFactory::PASSWORD)
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertSee('Scan de code met je app')
        ->assertVisible('.qr svg')
        ->assertVisible('code.sleutel')
        ->assertVisible('.tweestaps-sleutel button[data-copy]')
        ->assertNoJavaScriptErrors();

    $key = (string) $screen->script("() => document.querySelector('code.sleutel').dataset.copyText");

    expect($screen->script("() => document.querySelector('#made-cms-account-dialoog').matches(':modal')"))->toBeTrue()
        ->and($screen->script('() => document.activeElement.id'))->toBe('made-cms-code')
        ->and($editor->refresh()->two_factor_secret)->toBeNull();

    $screen->type('#made-cms-code', '000000')
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertSeeIn('#made-cms-code-fout', 'Die code klopt niet.');

    expect($screen->script("() => document.querySelector('code.sleutel').dataset.copyText"))->toBe($key);

    $screen->type('#made-cms-code', (new Google2FA)->getCurrentOtp($key))
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertSee('Bewaar je herstelcodes')
        ->assertVisible('.herstelcodes-blok button[data-copy]')
        ->assertVisible('.herstelcodes-blok button[data-print]')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelectorAll('li.herstelcode').length"))->toBe(8);

    useStoredEditor($editor);

    // The text of the button holds a comma, which the browser plugin reads as a list of selectors.
    $screen->assertSeeIn('#made-cms-account-dialoog button[type="submit"].knop', 'Klaar, tweestaps staat aan')
        ->click('#made-cms-account-dialoog button[type="submit"].knop');

    expect($screen->script("() => document.querySelector('#made-cms-account-dialoog') !== null"))->toBeTrue()
        ->and($screen->script("() => document.querySelector('.vinkje input').validity.valueMissing"))->toBeTrue();

    $screen->check('.vinkje input')
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertPathIs('/made-cms/account')
        ->assertSeeIn('#made-cms-inloggen', 'Aan sinds')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('#made-cms-account-dialoog')"))->toBeNull()
        ->and($editor->refresh()->two_factor_confirmed_at)->not->toBeNull();

    $screen->navigate('/made-cms/account?venster=herstelcodes')
        ->assertSee('Herstelcodes zie je maar één keer')
        ->assertDontSee('Bewaar je herstelcodes');
});

it('makes new recovery codes and turns two factor off from Beheren, after a code by mail', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create(['name' => 'Sam de Vries', 'email' => 'redacteur@example.com']);
    $this->actingAs($editor, 'made-cms');

    $screen = visit('/made-cms/account')->resize(1280, 800);

    $screen->click('Beheren')
        ->click('Liever een code per mail');

    $code = null;
    Notification::assertSentOnDemand(ConfirmationCodeNotification::class, function (ConfirmationCodeNotification $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    $screen->type('#made-cms-code', (string) $code)
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertSee('Staat aan sinds')
        ->assertSee('2 van 8 over. Elke code werkt één keer.')
        ->assertSee('App niet meer?')
        ->assertNoJavaScriptErrors();

    $screen->click('Nieuwe herstelcodes')
        ->assertSee('Je hebt nieuwe herstelcodes; de oude werken niet meer.')
        ->check('.vinkje input')
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertPathIs('/made-cms/account');

    useStoredEditor($editor);

    $screen->click('Beheren')
        ->assertSee('8 van 8 over. Elke code werkt één keer.')
        ->click('Tweestapsverificatie uitzetten')
        ->assertPathIs('/made-cms/account')
        ->assertSeeIn('#made-cms-inloggen .accountmelding', 'Tweestapsverificatie staat uit. Je krijgt er een mail over.')
        ->assertNoJavaScriptErrors();

    expect($editor->refresh()->two_factor_confirmed_at)->toBeNull();

    useStoredEditor($editor);

    $screen->navigate('/made-cms/account')
        ->assertSeeIn('#made-cms-inloggen a.inlogrij-knop[href$="venster=tweestaps#made-cms-inloggen"]', 'Aanzetten');
});

it('asks for a password first when the editor logs in without one', function (): void {
    $editor = Editor::factory()->withoutPassword()->create(['name' => 'Sam de Vries', 'email' => 'redacteur@example.com']);
    $this->actingAs($editor, 'made-cms');

    $screen = visit('/made-cms/account')->resize(1280, 800);

    $screen->click('Aanzetten')
        ->assertSee('Eerst een wachtwoord')
        ->assertDontSee('Bevestig dat jij het bent')
        ->click('Wachtwoord instellen')
        ->assertSee('Bevestig dat jij het bent')
        ->assertNoJavaScriptErrors();
});
