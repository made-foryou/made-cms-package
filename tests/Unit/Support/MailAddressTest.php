<?php

declare(strict_types=1);

use Made\CmsPackage\Support\MailAddress;

it('knows an address mail can go to', function (string $address, bool $valid): void {
    expect(MailAddress::isValid($address))->toBe($valid);
})->with([
    'an address' => ['info@example.org', true],
    'without a host' => ['info@', false],
    'two addresses' => ['info@example.org, training@example.org', false],
    'with spaces around it' => [' info@example.org ', false],
    'empty' => ['', false],
    'longer than mail is delivered to' => ['info@'.str_repeat(str_repeat('a', 60).'.', 4).'example.org', false],
]);
