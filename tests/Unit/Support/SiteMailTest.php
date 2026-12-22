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

it('reads the transport of a mailer from its url, the way Laravel does', function (): void {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp' => ['url' => 'smtp://user:secret@mail.example.org:587']]);

    expect(SiteMail::transport())->toBe('smtp')
        ->and(SiteMail::delivers())->toBeTrue();
});

it('names every mailer a failover or round robin hands a mail to', function (string $transport): void {
    config([
        'mail.default' => 'samen',
        'mail.mailers.samen' => ['transport' => $transport, 'mailers' => ['smtp', 'ses']],
        'mail.mailers.smtp' => ['transport' => 'smtp'],
        'mail.mailers.ses' => ['transport' => 'ses'],
    ]);

    expect(SiteMail::transport())->toBe($transport)
        ->and(SiteMail::mailers())->toBe(['smtp' => 'smtp', 'ses' => 'ses'])
        ->and(SiteMail::delivers())->toBeTrue();
})->with(['failover', 'roundrobin']);

it('knows a mail stays in as soon as one mailer of a failover keeps it or is not set up', function (?array $second, ?string $transport): void {
    config([
        'mail.default' => 'failover',
        'mail.mailers.failover' => ['transport' => 'failover', 'mailers' => ['smtp', 'tweede']],
        'mail.mailers.smtp' => ['transport' => 'smtp'],
        'mail.mailers.tweede' => $second,
    ]);

    expect(SiteMail::mailers())->toBe(['smtp' => 'smtp', 'tweede' => $transport])
        ->and(SiteMail::delivers())->toBeFalse();
})->with([
    'the log' => [['transport' => 'log'], 'log'],
    'not set up' => [null, null],
]);

it('looks inside a failover that holds a failover, and never twice', function (): void {
    config([
        'mail.default' => 'buiten',
        'mail.mailers.buiten' => ['transport' => 'failover', 'mailers' => ['binnen', 'smtp', 'buiten']],
        'mail.mailers.binnen' => ['transport' => 'failover', 'mailers' => ['smtp', 'log']],
        'mail.mailers.smtp' => ['transport' => 'smtp'],
        'mail.mailers.log' => ['transport' => 'log'],
    ]);

    expect(SiteMail::mailers())->toBe(['smtp' => 'smtp', 'log' => 'log'])
        ->and(SiteMail::delivers())->toBeFalse();
});

it('falls back on the from address of the mailer itself, which a mail of the CMS replaces when the site has one', function (?string $address, string $expected): void {
    config([
        'mail.from.address' => $address,
        'mail.default' => 'smtp',
        'mail.mailers.smtp' => ['transport' => 'smtp', 'from' => ['address' => 'mailer@example.org', 'name' => 'Mailer']],
    ]);

    expect(SiteMail::fromAddress())->toBe($expected);
})->with([
    'the site has none' => [null, 'mailer@example.org'],
    'the site has one' => ['site@example.org', 'site@example.org'],
]);

it('gives the address the site sends from, or none', function (mixed $address, ?string $expected): void {
    config(['mail.from.address' => $address]);

    expect(SiteMail::fromAddress())->toBe($expected);
})->with([
    'an address' => [' noreply@example.org ', 'noreply@example.org'],
    'empty' => ['', null],
    'none' => [null, null],
]);
