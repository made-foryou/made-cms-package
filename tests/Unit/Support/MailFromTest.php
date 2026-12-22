<?php

declare(strict_types=1);

use Illuminate\Notifications\Messages\MailMessage;
use Made\CmsPackage\Support\MailFrom;

it('sends from the address of the site under the name of the CMS', function (): void {
    config(['mail.from' => ['address' => 'inloggen@example.com', 'name' => 'TTV Merwestad']]);

    expect(MailFrom::apply(new MailMessage)->from)->toBe(['inloggen@example.com', 'Made CMS']);
});

it('sends under the configured name', function (): void {
    config([
        'mail.from' => ['address' => 'inloggen@example.com', 'name' => 'TTV Merwestad'],
        'made-cms-package.mail.from_name' => 'Beheer TTV Merwestad',
    ]);

    expect(MailFrom::apply(new MailMessage)->from)->toBe(['inloggen@example.com', 'Beheer TTV Merwestad']);
});

it('leaves the sender to the mailer when the site has no address', function (?string $address): void {
    config(['mail.from' => ['address' => $address, 'name' => null]]);

    expect(MailFrom::apply(new MailMessage)->from)->toBe([]);
})->with(['none' => [null], 'empty' => ['']]);

it('sends a mail of the site under a name of its own, and leaves it to the mailer without an address', function (?string $address, array $from): void {
    config(['mail.from' => ['address' => $address, 'name' => 'Laravel']]);

    expect(MailFrom::named(new MailMessage, 'Tafeltennisclub Voorbeeld')->from)->toBe($from);
})->with([
    'an address' => ['website@example.org', ['website@example.org', 'Tafeltennisclub Voorbeeld']],
    'none' => [null, []],
    'empty' => ['', []],
]);
