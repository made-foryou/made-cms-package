<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Passkeys;

use CBOR\ByteStringObject;
use CBOR\MapObject;
use CBOR\NegativeIntegerObject;
use CBOR\TextStringObject;
use CBOR\UnsignedIntegerObject;
use Made\CmsPackage\Access\Actions\AddPasskey;
use Made\CmsPackage\Access\Actions\StartPasskeyRegistration;
use Made\CmsPackage\Access\Data\PasskeyRegistration;
use Made\CmsPackage\Access\Data\PasskeyRegistrationStart;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\Passkey;
use OpenSSLAsymmetricKey;
use RuntimeException;

/**
 * A browser with a passkey on its device, for tests: it answers the options of the server the way
 * navigator.credentials answers them (as PublicKeyCredential.toJSON()), signed with a P-256 key of its own.
 * Every answer can carry a fault, to prove the server refuses it.
 */
final class FakeAuthenticator
{
    private const int USER_PRESENT = 0x01;

    private const int USER_VERIFIED = 0x04;

    private const int ATTESTED_DATA = 0x40;

    private readonly OpenSSLAsymmetricKey $key;

    /**
     * The id of the passkey as the authenticator holds it: raw bytes.
     */
    public readonly string $credentialId;

    /**
     * The user handle the passkey got when it was made, raw bytes; empty until then.
     */
    public string $userHandle = '';

    public function __construct(
        public string $origin = 'https://example.org',
        public int $signCount = 0,
        ?string $credentialId = null,
    ) {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);

        if ($key === false) {
            throw new RuntimeException('Could not make a P-256 key.');
        }

        $this->key = $key;
        $this->credentialId = $credentialId ?? random_bytes(16);
    }

    /**
     * Makes this passkey for the editor the way Je account does, so a test can log in with it.
     */
    public function registerFor(Editor $editor, string $name = 'Safari op Mac'): Passkey
    {
        $options = StartPasskeyRegistration::run(new PasskeyRegistrationStart($editor));

        return AddPasskey::run(new PasskeyRegistration($editor, $options, $this->create($options), $name, null));
    }

    /**
     * The id as the server stores it: base64url without padding.
     */
    public function id(): string
    {
        return self::encode($this->credentialId);
    }

    /**
     * The answer to the options for making a passkey.
     *
     * @param  array{challenge?: string, origin?: string, rp?: string, verified?: bool, type?: string}  $faults
     */
    public function create(string $options, array $faults = []): string
    {
        $creation = self::decodeJson($options);
        $rp = is_array($creation['rp'] ?? null) ? $creation['rp'] : [];
        $user = is_array($creation['user'] ?? null) ? $creation['user'] : [];
        $this->userHandle = self::decode(is_string($user['id'] ?? null) ? $user['id'] : '');

        $clientData = $this->clientData(
            type: $faults['type'] ?? 'webauthn.create',
            challenge: $faults['challenge'] ?? (is_string($creation['challenge'] ?? null) ? $creation['challenge'] : ''),
            origin: $faults['origin'] ?? $this->origin,
        );

        $authData = $this->authenticatorData(
            rpId: $faults['rp'] ?? (is_string($rp['id'] ?? null) ? $rp['id'] : ''),
            flags: self::USER_PRESENT | (($faults['verified'] ?? true) ? self::USER_VERIFIED : 0) | self::ATTESTED_DATA,
        ).$this->attestedCredentialData();

        $attestationObject = MapObject::create()
            ->add(TextStringObject::create('fmt'), TextStringObject::create('none'))
            ->add(TextStringObject::create('attStmt'), MapObject::create())
            ->add(TextStringObject::create('authData'), ByteStringObject::create($authData));

        return self::json([
            'id' => $this->id(),
            'rawId' => $this->id(),
            'type' => 'public-key',
            'authenticatorAttachment' => 'platform',
            'clientExtensionResults' => (object) [],
            'response' => [
                'clientDataJSON' => self::encode($clientData),
                'attestationObject' => self::encode((string) $attestationObject),
                'transports' => ['internal', 'hybrid'],
            ],
        ]);
    }

    /**
     * The answer to the options for logging in.
     *
     * @param  array{challenge?: string, origin?: string, rp?: string, verified?: bool, type?: string, signature?: bool, userHandle?: string}  $faults
     */
    public function get(string $options, array $faults = []): string
    {
        $request = self::decodeJson($options);

        $clientData = $this->clientData(
            type: $faults['type'] ?? 'webauthn.get',
            challenge: $faults['challenge'] ?? (is_string($request['challenge'] ?? null) ? $request['challenge'] : ''),
            origin: $faults['origin'] ?? $this->origin,
        );

        $authData = $this->authenticatorData(
            rpId: $faults['rp'] ?? (is_string($request['rpId'] ?? null) ? $request['rpId'] : ''),
            flags: self::USER_PRESENT | (($faults['verified'] ?? true) ? self::USER_VERIFIED : 0),
        );

        openssl_sign($authData.hash('sha256', $clientData, true), $signature, $this->key, OPENSSL_ALGO_SHA256);

        if ($faults['signature'] ?? false) {
            $signature = strrev((string) $signature);
        }

        return self::json([
            'id' => $this->id(),
            'rawId' => $this->id(),
            'type' => 'public-key',
            'authenticatorAttachment' => 'platform',
            'clientExtensionResults' => (object) [],
            'response' => [
                'clientDataJSON' => self::encode($clientData),
                'authenticatorData' => self::encode($authData),
                'signature' => self::encode((string) $signature),
                'userHandle' => self::encode($faults['userHandle'] ?? $this->userHandle),
            ],
        ]);
    }

    private function clientData(string $type, string $challenge, string $origin): string
    {
        return self::json(['type' => $type, 'challenge' => $challenge, 'origin' => $origin, 'crossOrigin' => false]);
    }

    private function authenticatorData(string $rpId, int $flags): string
    {
        return hash('sha256', $rpId, true).pack('C', $flags).pack('N', $this->signCount);
    }

    private function attestedCredentialData(): string
    {
        $details = openssl_pkey_get_details($this->key);

        if ($details === false || ! is_array($details['ec'] ?? null)) {
            throw new RuntimeException('Could not read the P-256 key.');
        }

        $coseKey = MapObject::create()
            ->add(UnsignedIntegerObject::create(1), UnsignedIntegerObject::create(2))
            ->add(UnsignedIntegerObject::create(3), NegativeIntegerObject::create(-7))
            ->add(NegativeIntegerObject::create(-1), UnsignedIntegerObject::create(1))
            ->add(NegativeIntegerObject::create(-2), ByteStringObject::create(str_pad((string) $details['ec']['x'], 32, "\0", STR_PAD_LEFT)))
            ->add(NegativeIntegerObject::create(-3), ByteStringObject::create(str_pad((string) $details['ec']['y'], 32, "\0", STR_PAD_LEFT)));

        return str_repeat("\0", 16).pack('n', strlen($this->credentialId)).$this->credentialId.$coseKey;
    }

    /**
     * @return array<string, mixed>
     */
    private static function decodeJson(string $json): array
    {
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return is_array($data) ? $data : [];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function json(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'), true);
    }
}
