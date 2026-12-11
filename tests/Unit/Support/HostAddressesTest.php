<?php

declare(strict_types=1);

use Made\CmsPackage\Support\HostAddresses;

it('reads an IPv4 address in every notation curl and a browser accept as the address it stands for', function (string $host, string $address): void {
    HostAddresses::resolveUsing(fn (string $name): never => throw new LogicException("{$name} is no name."));

    expect(HostAddresses::of($host))->toBe([$address]);
})->with([
    'the usual notation' => ['127.0.0.1', '127.0.0.1'],
    'shortened' => ['127.1', '127.0.0.1'],
    'one number' => ['2130706433', '127.0.0.1'],
    'hexadecimal parts' => ['0x7f.1', '127.0.0.1'],
    'one hexadecimal number' => ['0x7f000001', '127.0.0.1'],
    'octal parts' => ['0177.0.0.1', '127.0.0.1'],
    'zero' => ['0', '0.0.0.0'],
    'the metadata of a cloud server as one number' => ['2852039166', '169.254.169.254'],
    'a public address as one number' => ['134744072', '8.8.8.8'],
    'three parts' => ['10.1.258', '10.1.1.2'],
    'with a dot at the end' => ['127.0.0.1.', '127.0.0.1'],
    'in capitals' => ['0X7F.1', '127.0.0.1'],
]);

it('takes a host that ends in a number but is no IPv4 address as a name that does not exist', function (string $host): void {
    HostAddresses::resolveUsing(fn (string $name): never => throw new LogicException("{$name} is no name."));

    expect(HostAddresses::of($host))->toBe([]);
})->with([
    'a part above 255' => ['256.1.1.1'],
    'a last part too large' => ['1.2.3.16777216'],
    'a number above 32 bits' => ['4294967296'],
    'five parts' => ['1.2.3.4.5'],
    'an octal part with an 8' => ['08.1'],
    'an empty part' => ['1..1'],
    'a name before a number' => ['intranet.1'],
]);

it('gives an IPv6 address as itself, also between brackets', function (string $host, string $address): void {
    expect(HostAddresses::of($host))->toBe([$address]);
})->with([
    'the loopback address' => ['[::1]', '::1'],
    'mapped IPv4' => ['::ffff:127.0.0.1', '::ffff:127.0.0.1'],
    'a public address' => ['2001:4860:4860::8888', '2001:4860:4860::8888'],
]);

it('takes localhost and every name under it as this machine, as curl does, without looking it up', function (string $host): void {
    HostAddresses::resolveUsing(fn (string $name): never => throw new LogicException("{$name} is looked up."));

    expect(HostAddresses::of($host))->toBe(['127.0.0.1', '::1']);
})->with(['localhost', 'api.localhost', 'API.LOCALHOST.']);

it('looks a name up, also one that starts with something like a number', function (): void {
    $asked = [];
    HostAddresses::resolveUsing(function (string $name) use (&$asked): array {
        $asked[] = $name;

        return ['93.184.216.34', '2606:2800:220:1:248:1893:25c8:1946'];
    });

    expect(HostAddresses::of('NTTB.example'))->toBe(['93.184.216.34', '2606:2800:220:1:248:1893:25c8:1946'])
        ->and(HostAddresses::of('deadbeef.cafe'))->toBe(['93.184.216.34', '2606:2800:220:1:248:1893:25c8:1946'])
        ->and(HostAddresses::of('0xg.example.'))->toBe(['93.184.216.34', '2606:2800:220:1:248:1893:25c8:1946'])
        ->and($asked)->toBe(['nttb.example', 'deadbeef.cafe', '0xg.example']);
});

it('keeps only the addresses a name gives that are an IP address, each once', function (): void {
    HostAddresses::resolveUsing(fn (): array => ['93.184.216.34', 'not an address', '93.184.216.34', '::1']);

    expect(HostAddresses::of('nttb.example'))->toBe(['93.184.216.34', '::1']);
});

it('says an address is public only outside the server and every private or reserved network', function (string $address, bool $public): void {
    expect(HostAddresses::isPublic($address))->toBe($public);
})->with([
    'a public IPv4 address' => ['93.184.216.34', true],
    'a public IPv6 address' => ['2001:4860:4860::8888', true],
    'the loopback address' => ['127.0.0.1', false],
    'zero' => ['0.0.0.0', false],
    'a private network' => ['10.0.0.5', false],
    'a home network' => ['192.168.1.1', false],
    'a company network' => ['172.16.0.1', false],
    'the metadata of a cloud server' => ['169.254.169.254', false],
    'shared address space' => ['100.64.0.1', false],
    'multicast' => ['224.0.0.1', false],
    'broadcast' => ['255.255.255.255', false],
    'the loopback address of IPv6' => ['::1', false],
    'the unspecified IPv6 address' => ['::', false],
    'mapped IPv4' => ['::ffff:127.0.0.1', false],
    'a unique local IPv6 address' => ['fd00::1', false],
    'a link-local IPv6 address' => ['fe80::1', false],
    'IPv6 multicast' => ['ff02::1', false],
    'no address' => ['nttb.example', false],
]);
