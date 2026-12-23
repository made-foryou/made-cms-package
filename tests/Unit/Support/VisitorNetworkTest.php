<?php

declare(strict_types=1);

use Made\CmsPackage\Support\VisitorNetwork;

it('names the network an address is in', function (?string $ip, string $network): void {
    expect(VisitorNetwork::of($ip))->toBe($network);
})->with([
    'an IPv4 address as it is' => ['192.0.2.10', '192.0.2.10'],
    'an IPv4 address written as IPv6' => ['::ffff:192.0.2.10', '::ffff:192.0.2.10'],
    'an IPv6 address as its /64' => ['2001:db8:1:2:3:4:5:6', '2001:db8:1:2::'],
    'another address of the same /64' => ['2001:db8:1:2:aaaa::1', '2001:db8:1:2::'],
    'no address' => [null, 'unknown'],
    'something that is no address' => ['localhost', 'unknown'],
]);
