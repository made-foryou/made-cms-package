<?php

declare(strict_types=1);

beforeEach(function (): void {
    // A site whose app speaks English, with the CMS in Dutch: the mail follows the CMS.
    config(['app.url' => 'http://localhost', 'app.locale' => 'en', 'made-cms-package.launcher.locale' => 'nl']);
    app()->setLocale('en');
    useWorkbenchSite();
});

it('names the device in the language of the mail', function (string $address): void {
    $screen = visit($address);

    $text = (string) $screen->script('() => document.body.innerText');
    $dutch = array_values((array) trans('made-cms-package::mail.devices', [], 'nl'));
    $english = array_values((array) trans('made-cms-package::mail.devices', [], 'en'));

    expect(array_filter($dutch, static fn (string $device): bool => str_contains($text, $device)))->not->toBeEmpty()
        ->and(array_filter($english, static fn (string $device): bool => str_contains($text, $device)))->toBeEmpty();
})->with([
    'login code' => '/werkbank/mail/inlogcode',
    'confirmation code' => '/werkbank/mail/bevestigcode',
    'change of the account' => '/werkbank/mail/account',
    'address changed' => '/werkbank/mail/adres-gewijzigd',
]);

it('shows every mail of a change of two factor in Dutch, with the count of recovery codes', function (string $change, int $count, string $what): void {
    visit('/werkbank/mail/account?wijziging='.$change.'&aantal='.$count)
        ->assertSee($what)
        ->assertSee('Was jij dit niet?')
        ->assertNoJavaScriptErrors();
})->with([
    'two factor on' => ['two_factor_enabled', 8, 'Tweestapsverificatie aangezet, 8 herstelcodes'],
    'two factor off' => ['two_factor_disabled', 0, 'Tweestapsverificatie uitgezet'],
    'new recovery codes' => ['recovery_codes_regenerated', 8, 'Nieuwe herstelcodes (8)'],
    'a recovery code used' => ['recovery_code_used', 3, 'Herstelcode gebruikt, nog 3 over'],
]);

it('shows the mails of a passkey in Dutch, with its name', function (string $change, string $what): void {
    visit('/werkbank/mail/account?wijziging='.$change)
        ->assertSee($what)
        ->assertSee('Was jij dit niet?')
        ->assertNoJavaScriptErrors();
})->with([
    'a passkey added' => ['passkey_added', 'Passkey toegevoegd: Safari op Mac'],
    'a passkey removed' => ['passkey_removed', 'Passkey verwijderd: Safari op Mac'],
]);

it('shows the mails of a change of the address in Dutch', function (string $address, string $what): void {
    visit($address)
        ->assertSee($what)
        ->assertNoJavaScriptErrors();
})->with([
    'the code on the new address' => ['/werkbank/mail/adrescode', 'Hoi, hier is de code voor je nieuwe adres.'],
    'the old address' => ['/werkbank/mail/adres-gewijzigd', 'Dit was ik niet'],
    'the address back' => ['/werkbank/mail/account?wijziging=email_change_undone', 'E-mailadres teruggezet, wachtwoord, tweestapsverificatie en passkeys weg'],
]);

it('shows the test mail of the forms in Dutch, with the forms that mail to the address', function (): void {
    visit('/werkbank/mail/formulier-proef')
        ->assertSee('komen hier aan')
        ->assertSee('Zaalhuur')
        ->assertNoJavaScriptErrors();
});
