<?php

declare(strict_types=1);

use Made\CmsPackage\Support\SiteMail;

it('names the transport of the mailer the site sends with', function (): void {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp' => ['transport' => 'smtp']]);

    expect(SiteMail::transport())->toBe('smtp')
        ->and(SiteMail::delivers())->toBeTrue();
});

it('knows that mail written to the log or kept in memory never leaves the site', function (string $transport): void {
    config(['mail.default' => 'proef', 'mail.mailers.proef' => ['transport' => $transport]]);

    expect(SiteMail::transport())->toBe($transport)
        ->and(SiteMail::delivers())->toBeFalse();
})->with(['log', 'array']);

it('knows a mailer that is not set up delivers nothing', function (): void {
    config(['mail.default' => 'weg']);

    expect(SiteMail::mailer())->toBe('weg')
        ->and(SiteMail::transport())->toBeNull()
        ->and(SiteMail::delivers())->toBeFalse();
});

it('knows a site without a mailer delivers nothing', function (): void {
    config(['mail.default' => null]);

    expect(SiteMail::mailer())->toBeNull()
        ->and(SiteMail::transport())->toBeNull()
        ->and(SiteMail::delivers())->toBeFalse();
});

it('gives the address the site sends from, or none', function (mixed $address, ?string $expected): void {
    config(['mail.from.address' => $address]);

    expect(SiteMail::fromAddress())->toBe($expected);
})->with([
    'an address' => [' noreply@example.org ', 'noreply@example.org'],
    'empty' => ['', null],
    'none' => [null, null],
]);
