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
]);
