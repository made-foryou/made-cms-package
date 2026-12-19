<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Access;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\Passkey;

/**
 * @extends Factory<Passkey>
 */
final class PasskeyFactory extends Factory
{
    protected $model = Passkey::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $credentialId = self::encode(random_bytes(16));

        return [
            'editor_id' => Editor::factory(),
            'credential_id' => $credentialId,
            'credential_hash' => hash('sha256', $credentialId),
            // A record of the shape WebAuthn stores, with a public key nobody holds the private half of.
            'record' => json_encode([
                'publicKeyCredentialId' => $credentialId,
                'type' => 'public-key',
                'transports' => ['internal'],
                'attestationType' => 'none',
                'trustPath' => [],
                'aaguid' => '00000000-0000-0000-0000-000000000000',
                'credentialPublicKey' => 'pQECAyYgASFYIMLQetmW-2mcuDtMkH9lg5J-o3_m0d-QZUDOypeHRm1tIlggIOhZI5BUatJiYTa7qKHdwPAuGXMTMlA8LiNTq4fHPKM',
                'userHandle' => self::encode(random_bytes(32)),
                'counter' => 0,
                'uvInitialized' => true,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            'name' => fake()->randomElement(['Safari op Mac', 'Chrome op Windows', 'Laptop thuis', 'Telefoon']),
            'last_used_at' => null,
        ];
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
