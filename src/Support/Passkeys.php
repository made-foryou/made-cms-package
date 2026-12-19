<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

use ParagonIE\ConstantTime\Base64UrlSafe;
use Symfony\Component\Serializer\Encoder\JsonEncode;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use Throwable;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AttestationStatement\NoneAttestationStatementSupport;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

/**
 * The one place that knows WebAuthn: the options a browser gets to make a passkey or to log in with one, and the
 * check of what it answers. Everything goes in and out as text (JSON, base64url ids), so nothing else in the package
 * touches the library.
 *
 * A passkey belongs to the domain of the configured url, without www (the relying party), and only an origin of that
 * url, with or without www, may use it: never the Host of a request. The editor always unlocks it (userVerification
 * required), which is why a passkey needs no second factor, and the device finds it by itself (a resident key), so
 * logging in never names the passkeys of an address.
 */
final class Passkeys
{
    /**
     * How long the browser waits for the editor, and how long the options of the server work.
     */
    public const int TIMEOUT_SECONDS = 300;

    /**
     * The longest id of a passkey WebAuthn allows (1023 bytes), as base64url.
     */
    private const int MAX_ID_LENGTH = 1364;

    private static ?SerializerInterface $serializer = null;

    /**
     * Whether a browser can make a passkey for the configured url: over https, or on localhost, and on a domain,
     * because a passkey can never belong to an ip address.
     */
    public static function supported(): bool
    {
        $url = config('app.url');
        $scheme = is_string($url) ? parse_url($url, PHP_URL_SCHEME) : null;
        $host = is_string($url) ? parse_url($url, PHP_URL_HOST) : null;

        if (! is_string($scheme) || ! is_string($host) || $host === '' || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        $host = strtolower($host);

        return strtolower($scheme) === 'https' || $host === 'localhost' || str_ends_with($host, '.localhost');
    }

    /**
     * The domain a passkey belongs to: the host of the configured url without www, so it works on both.
     */
    public static function relyingPartyId(): string
    {
        return strtolower(Site::host());
    }

    /**
     * The origins that may use a passkey: that of the configured url, and the same with or without www.
     *
     * @return list<string>
     */
    public static function origins(): array
    {
        $url = config('app.url');
        $parts = is_string($url) ? parse_url($url) : false;

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return [];
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $twin = str_starts_with($host, 'www.') ? substr($host, 4) : 'www.'.$host;

        if (filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false || $host === 'localhost' || str_ends_with($host, '.localhost')) {
            return [$scheme.'://'.$host.$port];
        }

        return [$scheme.'://'.$host.$port, $scheme.'://'.$twin.$port];
    }

    /**
     * The options for the browser to make a passkey for this user, never again on a device that holds one of the
     * excluded passkeys.
     *
     * @param  string  $userHandle  raw bytes, the same for every passkey of the user
     * @param  list<string>  $excludedIds  base64url ids of the passkeys the user has
     */
    public static function creationOptions(string $userHandle, string $userName, string $displayName, array $excludedIds): string
    {
        $options = PublicKeyCredentialCreationOptions::create(
            rp: PublicKeyCredentialRpEntity::create(Site::name(), self::relyingPartyId()),
            user: PublicKeyCredentialUserEntity::create($userName, $userHandle, $displayName),
            challenge: random_bytes(32),
            pubKeyCredParams: [PublicKeyCredentialParameters::createPk(-7), PublicKeyCredentialParameters::createPk(-257)],
            authenticatorSelection: AuthenticatorSelectionCriteria::create(
                userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
                residentKey: AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_REQUIRED,
            ),
            attestation: PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            excludeCredentials: array_map(
                fn (string $id): PublicKeyCredentialDescriptor => PublicKeyCredentialDescriptor::create(
                    PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
                    Base64UrlSafe::decodeNoPadding($id),
                ),
                $excludedIds,
            ),
            timeout: self::TIMEOUT_SECONDS * 1000,
        );

        return self::serialize($options);
    }

    /**
     * The options for the browser to log in. They name no passkey: the browser shows those it holds for this domain,
     * so the answer never tells which addresses have one.
     */
    public static function requestOptions(): string
    {
        $options = PublicKeyCredentialRequestOptions::create(
            challenge: random_bytes(32),
            rpId: self::relyingPartyId(),
            userVerification: PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            timeout: self::TIMEOUT_SECONDS * 1000,
        );

        return self::serialize($options);
    }

    /**
     * The base64url id of the passkey an answer of the browser names, read without checking anything else.
     */
    public static function credentialId(string $answer): ?string
    {
        $data = json_decode($answer, true);
        $id = is_array($data) ? ($data['rawId'] ?? null) : null;

        if (! is_string($id) || $id === '' || strlen($id) > self::MAX_ID_LENGTH || preg_match('/^[A-Za-z0-9_-]+$/', $id) !== 1) {
            return null;
        }

        return $id;
    }

    /**
     * Checks the answer of the browser to the options for making a passkey. Null for anything that is not a passkey
     * made for exactly these options, on an origin of the site and unlocked by the editor. Gives the base64url id, the
     * raw user handle it was made for and the record to store.
     *
     * @return array{id: string, userHandle: string, record: string}|null
     */
    public static function register(string $options, string $answer): ?array
    {
        if (! self::supported()) {
            return null;
        }

        try {
            $creation = self::serializer()->deserialize($options, PublicKeyCredentialCreationOptions::class, 'json');
            $credential = self::serializer()->deserialize($answer, PublicKeyCredential::class, 'json');

            if (! $credential->response instanceof AuthenticatorAttestationResponse) {
                return null;
            }

            $record = AuthenticatorAttestationResponseValidator::create(self::ceremonies()->creationCeremony())
                ->check($credential->response, $creation, self::relyingPartyId());
        } catch (Throwable) {
            // What a browser sends is untrusted: whatever cannot be read or checked is a passkey that was not made.
            return null;
        }

        return [
            'id' => Base64UrlSafe::encodeUnpadded($record->publicKeyCredentialId),
            'userHandle' => $record->userHandle,
            'record' => self::serialize($record),
        ];
    }

    /**
     * Checks the answer of the browser to the options for logging in against the stored record of its passkey. Null
     * for anything that is not this passkey, signing exactly these options on an origin of the site, unlocked by the
     * editor and with a counter that went up (unless the passkey keeps none).
     *
     * @return string|null the record with its new counter, to store
     */
    public static function verify(string $options, string $answer, string $record): ?string
    {
        if (! self::supported()) {
            return null;
        }

        try {
            $request = self::serializer()->deserialize($options, PublicKeyCredentialRequestOptions::class, 'json');
            $credential = self::serializer()->deserialize($answer, PublicKeyCredential::class, 'json');
            $stored = self::serializer()->deserialize($record, CredentialRecord::class, 'json');

            if (! $credential->response instanceof AuthenticatorAssertionResponse || ! hash_equals($stored->publicKeyCredentialId, $credential->rawId)) {
                return null;
            }

            $updated = AuthenticatorAssertionResponseValidator::create(self::ceremonies()->requestCeremony())
                ->check($stored, $credential->response, $request, self::relyingPartyId(), null);
        } catch (Throwable) {
            // What a browser sends is untrusted: whatever cannot be read or checked is a login that did not happen.
            return null;
        }

        return self::serialize($updated);
    }

    private static function ceremonies(): CeremonyStepManagerFactory
    {
        $factory = new CeremonyStepManagerFactory;
        $factory->setAllowedOrigins(self::origins());

        return $factory;
    }

    private static function serialize(object $value): string
    {
        return self::serializer()->serialize($value, 'json', [
            AbstractObjectNormalizer::SKIP_NULL_VALUES => true,
            JsonEncode::OPTIONS => JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
        ]);
    }

    private static function serializer(): SerializerInterface
    {
        return self::$serializer ??= (new WebauthnSerializerFactory(
            new AttestationStatementSupportManager([new NoneAttestationStatementSupport]),
        ))->create();
    }
}
