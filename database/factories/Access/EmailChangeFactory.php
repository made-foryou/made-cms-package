<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Access;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Access\Actions\IssueLoginCode;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;

/**
 * @extends Factory<EmailChange>
 */
final class EmailChangeFactory extends Factory
{
    protected $model = EmailChange::class;

    /**
     * The plain code behind the default hash, for tests that change an address with a code.
     */
    public const string CODE = '246810';

    /**
     * The plain browser binding behind the default hash.
     */
    public const string BINDING = 'browser-binding';

    /**
     * The plain token behind the hash of a confirmed change, for tests that undo it.
     */
    public const string UNDO_TOKEN = 'undo-token-of-the-factory-that-is-long-enough-to-look-like-a-real-one';

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'editor_id' => Editor::factory(),
            'email' => fake()->unique()->safeEmail(),
            'previous_email' => fake()->unique()->safeEmail(),
            'code_hash' => IssueLoginCode::make()->codeHash(self::CODE),
            'attempts' => 0,
            'session_hash' => hash('sha256', self::BINDING),
            'expires_at' => now()->addMinutes(10),
            'consumed_at' => null,
            'confirmed_at' => null,
            'undo_hash' => null,
            'undo_expires_at' => null,
            'undone_at' => null,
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

    /**
     * The code matched: the address changed and the old one got the link to undo it.
     */
    public function confirmed(): self
    {
        return $this->state(fn (): array => [
            'consumed_at' => now(),
            'confirmed_at' => now(),
            'undo_hash' => hash('sha256', self::UNDO_TOKEN),
            'undo_expires_at' => now()->addHours(24),
        ]);
    }

    /**
     * The link of a confirmed change expired: the old address can no longer undo it.
     */
    public function linkExpired(): self
    {
        return $this->state(fn (): array => [
            'undo_expires_at' => now()->subMinute(),
        ]);
    }

    public function undone(): self
    {
        return $this->state(fn (): array => [
            'undone_at' => now(),
        ]);
    }
}
