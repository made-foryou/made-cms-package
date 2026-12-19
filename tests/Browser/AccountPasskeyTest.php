<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\Passkey;
use Made\CmsPackage\Access\Notifications\AccountChangedNotification;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;
use Made\CmsPackage\Tests\Fixtures\Passkeys\FakeAuthenticator;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    useReleaseNotes([]);
    Notification::fake();

    $this->editor = Editor::factory()->create(['name' => 'Sam de Vries', 'email' => 'redacteur@example.com']);
    $this->actingAs($this->editor, 'made-cms');

    // The device of the editor, behind a route of the test: the page talks to navigator.credentials as it would to a
    // real device, which signs for the origin the browser server answers on.
    $device = new FakeAuthenticator(origin: 'http://localhost');

    Route::post('_test/passkey-create', function (Request $request) use ($device) {
        $device->origin = $request->getSchemeAndHttpHost();

        return response($device->create($request->getContent()), 200, ['Content-Type' => 'application/json']);
    });
});

/**
 * A browser that hands the options to the device behind the route of the test, or whose device refuses as named.
 */
function fakePasskeyCreator(?string $refusal = null): string
{
    $answer = $refusal === null
        ? "fetch('/_test/passkey-create', { method: 'POST', body: JSON.stringify(publicKey) }).then((response) => response.json()).then((json) => ({ toJSON: () => json }))"
        : "Promise.reject(new DOMException('Refused', '{$refusal}'))";

    return <<<JS
        () => {
            window.PublicKeyCredential ??= function () {};
            PublicKeyCredential.parseCreationOptionsFromJSON = (options) => options;
            navigator.credentials.create = ({ publicKey }) => {$answer};
        }
        JS;
}

/** Je account at a domain (a passkey never belongs to an ip address), at the window to add one, confirmed. */
function openAddPasskey(): mixed
{
    $screen = visit('/made-cms/account?venster=passkey')->withHost('localhost')->resize(1280, 800);

    return $screen->assertSee('Bevestig dat jij het bent')
        ->type('#made-cms-password', EditorFactory::PASSWORD)
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertSee('Inloggen met je apparaat');
}

it('adds a passkey after confirming, gives it a name and lists it as new', function (): void {
    $screen = openAddPasskey();
    $screen->script(fakePasskeyCreator());

    $screen->click('[data-passkey-add]')
        ->assertSee('Gelukt. Geef hem een naam')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('#made-cms-account-dialoog input[name=\"name\"]').value"))->not->toBe('')
        ->and($screen->script('() => document.activeElement.name'))->toBe('name');

    $screen->clear('#made-cms-account-dialoog input[name="name"]')
        ->type('#made-cms-account-dialoog input[name="name"]', 'Laptop thuis')
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertPathIs('/made-cms/account')
        ->assertSee('Je passkey ‘Laptop thuis’ is toegevoegd.')
        ->assertSeeIn('.passkeylijst', 'Laptop thuis')
        ->assertSeeIn('.passkeylijst', 'Nieuw')
        ->assertSeeIn('#made-cms-inloggen', 'Nog een toevoegen')
        ->assertNoJavaScriptErrors();

    expect(Passkey::query()->ofEditor($this->editor->id)->sole()->name)->toBe('Laptop thuis');
    // The mail goes when the passkey is added, before it has the name the editor gives it.
    Notification::assertSentOnDemand(AccountChangedNotification::class, fn (AccountChangedNotification $notification): bool => $notification->change === AccountChange::PasskeyAdded);
});

it('says the window of the device closed and tries again from there', function (): void {
    $screen = openAddPasskey();
    $screen->script(fakePasskeyCreator('NotAllowedError'));

    $screen->click('[data-passkey-add]')
        ->assertSee('Het venster van je apparaat is gesloten, of het duurde te lang. Aan je account is niets veranderd.')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.activeElement.matches('[data-passkey-add]')"))->toBeTrue();

    $screen->script(fakePasskeyCreator());
    $screen->click('[data-passkey-add]')
        ->assertSee('Gelukt. Geef hem een naam');

    expect(Passkey::query()->ofEditor($this->editor->id)->count())->toBe(1);
});

it('says this device holds a passkey of the account already', function (): void {
    $screen = openAddPasskey();
    $screen->script(fakePasskeyCreator('InvalidStateError'));

    $screen->click('[data-passkey-add]')
        ->assertSee('Hier staat al een passkey')
        ->assertNoJavaScriptErrors();
});

it('says a browser that cannot make a passkey cannot', function (): void {
    $screen = openAddPasskey();
    $screen->script('() => { delete window.PublicKeyCredential; }');

    $screen->click('[data-passkey-add]')
        ->assertSee('Deze browser kan geen passkey maken')
        ->assertNoJavaScriptErrors();
});

it('renames a passkey and removes it after confirming', function (): void {
    $passkey = Passkey::factory()->for($this->editor)->create(['name' => 'Telefoon']);

    $screen = visit('/made-cms/account')->withHost('localhost')->resize(1280, 800);

    $screen->click('[aria-label="Naam wijzigen van Telefoon"]')
        ->assertSee('Naam wijzigen')
        ->clear('#made-cms-account-dialoog input[name="name"]')
        ->type('#made-cms-account-dialoog input[name="name"]', 'Telefoon werk')
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertSee('De naam is gewijzigd in ‘Telefoon werk’.')
        ->assertSeeIn('.passkeylijst', 'Telefoon werk');

    $screen->click('[aria-label="Telefoon werk verwijderen"]')
        ->assertSee('Bevestig dat jij het bent')
        ->type('#made-cms-password', EditorFactory::PASSWORD)
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertSee('‘Telefoon werk’ verwijderen?')
        // The text of the button holds a comma, which the browser plugin reads as a list of selectors.
        ->click('#made-cms-account-dialoog button[type="submit"].knop')
        ->assertPathIs('/made-cms/account')
        ->assertSee('De passkey ‘Telefoon werk’ is verwijderd.')
        ->assertMissing('.passkeylijst')
        ->assertNoJavaScriptErrors();

    expect(Passkey::query()->find($passkey->id))->toBeNull();
});
