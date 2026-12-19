<?php

declare(strict_types=1);

use Made\CmsPackage\Support\Passkeys;
use Made\CmsPackage\Tests\Fixtures\Passkeys\FakeAuthenticator;

beforeEach(function (): void {
    config(['app.url' => 'https://www.example.org', 'app.name' => 'Voorbeeldclub']);
});

/**
 * @return array<string, mixed>
 */
function passkeyJson(string $json): array
{
    $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

    return is_array($data) ? $data : [];
}

/**
 * @param  list<string>  $excluded
 */
function passkeyCreationOptions(array $excluded = []): string
{
    return Passkeys::creationOptions(userHandle: str_repeat('h', 32), userName: 'sanne@example.org', displayName: 'Sanne de Vries', excludedIds: $excluded);
}

/**
 * A passkey the fake authenticator made, as the server stores it.
 *
 * @return array{FakeAuthenticator, string}
 */
function registeredPasskey(): array
{
    $authenticator = new FakeAuthenticator(origin: 'https://www.example.org');
    $options = passkeyCreationOptions();
    $registered = Passkeys::register($options, $authenticator->create($options));

    expect($registered)->not->toBeNull();

    return [$authenticator, $registered['record'] ?? ''];
}

it('works on the domain of the site, without www', function (): void {
    expect(Passkeys::relyingPartyId())->toBe('example.org')
        ->and(Passkeys::origins())->toBe(['https://www.example.org', 'https://example.org']);
});

it('keeps the port of the site in its origins', function (): void {
    config(['app.url' => 'http://localhost:8000']);

    expect(Passkeys::origins())->toBe(['http://localhost:8000']);
});

it('works only where a browser can make a passkey', function (string $url, bool $supported): void {
    config(['app.url' => $url]);

    expect(Passkeys::supported())->toBe($supported);
})->with([
    'https' => ['https://example.org', true],
    'https with a folder' => ['https://example.org/club', true],
    'localhost' => ['http://localhost:8000', true],
    'a name under localhost' => ['http://club.localhost', true],
    'plain http' => ['http://example.org', false],
    'an ip address' => ['http://127.0.0.1:8000', false],
    'an ip address over https' => ['https://192.0.2.1', false],
    'an ipv6 address' => ['https://[2001:db8::1]', false],
    'no address' => ['', false],
]);

it('asks for a passkey the editor unlocks, without attestation, that the device finds by itself', function (): void {
    $options = passkeyJson(passkeyCreationOptions(excluded: ['AQID']));

    expect($options['rp'])->toEqual(['name' => 'Voorbeeldclub', 'id' => 'example.org'])
        ->and($options['user'])->toEqual(['name' => 'sanne@example.org', 'id' => rtrim(strtr(base64_encode(str_repeat('h', 32)), '+/', '-_'), '='), 'displayName' => 'Sanne de Vries'])
        ->and($options['authenticatorSelection'])->toMatchArray(['userVerification' => 'required', 'residentKey' => 'required'])
        ->and($options['attestation'])->toBe('none')
        ->and($options['timeout'])->toBe(Passkeys::TIMEOUT_SECONDS * 1000)
        ->and(array_column($options['pubKeyCredParams'], 'alg'))->toBe([-7, -257])
        ->and(array_column($options['excludeCredentials'], 'id'))->toBe(['AQID'])
        ->and(strlen((string) base64_decode(strtr($options['challenge'], '-_', '+/'))))->toBe(32);
});

it('makes a new challenge every time', function (): void {
    expect(passkeyJson(passkeyCreationOptions())['challenge'])->not->toBe(passkeyJson(passkeyCreationOptions())['challenge'])
        ->and(passkeyJson(Passkeys::requestOptions())['challenge'])->not->toBe(passkeyJson(Passkeys::requestOptions())['challenge']);
});

it('asks to log in with any passkey of the site, unlocked by the editor', function (): void {
    $options = passkeyJson(Passkeys::requestOptions());

    expect($options['rpId'])->toBe('example.org')
        ->and($options['userVerification'])->toBe('required')
        ->and($options['timeout'])->toBe(Passkeys::TIMEOUT_SECONDS * 1000)
        ->and($options['allowCredentials'] ?? [])->toBe([]);
});

it('stores a passkey the browser made for these options', function (): void {
    $authenticator = new FakeAuthenticator(origin: 'https://www.example.org');
    $options = passkeyCreationOptions();

    $registered = Passkeys::register($options, $authenticator->create($options));

    expect($registered['id'] ?? null)->toBe($authenticator->id())
        ->and($registered['userHandle'] ?? null)->toBe(str_repeat('h', 32))
        ->and(passkeyJson($registered['record'] ?? '{}'))->toMatchArray([
            'publicKeyCredentialId' => $authenticator->id(),
            'userHandle' => rtrim(strtr(base64_encode(str_repeat('h', 32)), '+/', '-_'), '='),
            'counter' => 0,
            'transports' => ['internal', 'hybrid'],
        ]);
});

it('also takes a passkey made on the address without www', function (): void {
    $authenticator = new FakeAuthenticator(origin: 'https://example.org');
    $options = passkeyCreationOptions();

    expect(Passkeys::register($options, $authenticator->create($options)))->not->toBeNull();
});

it('refuses a passkey that does not answer these options', function (array $faults): void {
    $authenticator = new FakeAuthenticator(origin: 'https://www.example.org');
    $options = passkeyCreationOptions();

    expect(Passkeys::register($options, $authenticator->create($options, $faults)))->toBeNull();
})->with([
    'another challenge' => [['challenge' => 'AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA']],
    'another site' => [['origin' => 'https://example.net']],
    'a subdomain' => [['origin' => 'https://evil.example.org']],
    'another domain for the passkey' => [['rp' => 'example.net']],
    'not unlocked by the editor' => [['verified' => false]],
    'an answer to logging in' => [['type' => 'webauthn.get']],
]);

it('refuses what is no answer of a passkey', function (string $answer): void {
    expect(Passkeys::register(passkeyCreationOptions(), $answer))->toBeNull();
})->with([
    'empty' => [''],
    'no json' => ['passkey'],
    'an empty object' => ['{}'],
    'a broken response' => ['{"id":"AQID","rawId":"AQID","type":"public-key","response":{"clientDataJSON":"e30","attestationObject":"oA"}}'],
]);

it('refuses everything where no browser can make a passkey', function (): void {
    $authenticator = new FakeAuthenticator(origin: 'http://127.0.0.1:8000');
    $options = passkeyCreationOptions();
    config(['app.url' => 'http://127.0.0.1:8000']);

    expect(Passkeys::register($options, $authenticator->create($options)))->toBeNull();
});

it('lets a passkey log in and keeps its counter', function (): void {
    [$authenticator, $record] = registeredPasskey();
    $authenticator->signCount = 5;
    $options = Passkeys::requestOptions();

    $updated = Passkeys::verify($options, $authenticator->get($options), $record);

    expect($updated)->not->toBeNull()
        ->and(passkeyJson($updated ?? '{}')['counter'])->toBe(5);
});

it('lets a passkey without a counter log in again and again', function (): void {
    [$authenticator, $record] = registeredPasskey();

    foreach ([1, 2] as $round) {
        $options = Passkeys::requestOptions();
        $record = Passkeys::verify($options, $authenticator->get($options), $record);

        expect($record)->not->toBeNull();
    }
});

it('refuses a login that does not answer these options', function (array $faults): void {
    [$authenticator, $record] = registeredPasskey();
    $options = Passkeys::requestOptions();

    expect(Passkeys::verify($options, $authenticator->get($options, $faults), $record))->toBeNull();
})->with([
    'another challenge' => [['challenge' => 'AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA']],
    'another site' => [['origin' => 'https://example.net']],
    'another domain for the passkey' => [['rp' => 'example.net']],
    'not unlocked by the editor' => [['verified' => false]],
    'a wrong signature' => [['signature' => true]],
    'another user' => [['userHandle' => str_repeat('x', 32)]],
    'an answer to making one' => [['type' => 'webauthn.create']],
]);

it('refuses a counter that went back, because that points to a copy', function (): void {
    [$authenticator, $record] = registeredPasskey();
    $authenticator->signCount = 9;
    $options = Passkeys::requestOptions();
    $record = Passkeys::verify($options, $authenticator->get($options), $record) ?? '';

    $authenticator->signCount = 4;
    $options = Passkeys::requestOptions();

    expect(Passkeys::verify($options, $authenticator->get($options), $record))->toBeNull();
});

it('refuses a login with another passkey than the stored one', function (): void {
    [, $record] = registeredPasskey();
    $other = new FakeAuthenticator(origin: 'https://www.example.org');
    $other->userHandle = str_repeat('h', 32);
    $options = Passkeys::requestOptions();

    expect(Passkeys::verify($options, $other->get($options), $record))->toBeNull();
});

it('reads the id of the passkey in an answer', function (): void {
    $authenticator = new FakeAuthenticator;

    expect(Passkeys::credentialId($authenticator->get(Passkeys::requestOptions())))->toBe($authenticator->id())
        ->and(Passkeys::credentialId(''))->toBeNull()
        ->and(Passkeys::credentialId('{"rawId":["AQID"]}'))->toBeNull()
        ->and(Passkeys::credentialId('{"rawId":"not base64url!"}'))->toBeNull()
        ->and(Passkeys::credentialId('{"rawId":"'.str_repeat('A', 2000).'"}'))->toBeNull();
});
