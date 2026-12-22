<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Forms;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Forms\Models\FormSetupKey;

/**
 * A key the code set up whose form is gone, unless it is made for a form.
 *
 * @extends Factory<FormSetupKey>
 */
final class FormSetupKeyFactory extends Factory
{
    protected $model = FormSetupKey::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => 'formulier-'.$this->faker->unique()->numberBetween(1, 1_000_000),
            'form_id' => null,
        ];
    }

    public function withKey(string $key): self
    {
        return $this->state(fn (): array => ['key' => $key]);
    }
}
