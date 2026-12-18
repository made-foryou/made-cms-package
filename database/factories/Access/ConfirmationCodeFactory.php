<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Access;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Access\Actions\IssueLoginCode;
use Made\CmsPackage\Access\Models\ConfirmationCode;
use Made\CmsPackage\Access\Models\Editor;

/**
 * @extends Factory<ConfirmationCode>
 */
final class ConfirmationCodeFactory extends Factory
{
    protected $model = ConfirmationCode::class;

    /**
     * The plain code behind the default hash, for tests that confirm with a code.
     */
    public const string CODE = '654321';

    /**
     * The plain browser binding behind the default hash.
     */
    public const string BINDING = 'browser-binding';

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'editor_id' => Editor::factory(),
            'code_hash' => IssueLoginCode::make()->codeHash(self::CODE),
            'attempts' => 0,
            'session_hash' => hash('sha256', self::BINDING),
            'expires_at' => now()->addMinutes(10),
            'consumed_at' => null,
        ];
    }

    public function expired(): self
    {
        return $this->state(fn (): array => [
            'expires_at' => now()->subMinute(),
        ]);
    }

    public function consumed(): self
    {
        return $this->state(fn (): array => [
            'consumed_at' => now()->subMinute(),
        ]);
    }
}
