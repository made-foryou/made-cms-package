<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Forms;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Models\Form;

/**
 * A draft form with a key and name of its own, mailing to the default address and thanking with the default text.
 *
 * @extends Factory<Form>
 */
final class FormFactory extends Factory
{
    protected $model = Form::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = $this->faker->unique()->numberBetween(1, 1_000_000);

        return [
            'key' => 'formulier-'.$number,
            'name' => 'Formulier '.$number,
            'state' => FormState::Draft,
        ];
    }

    public function withKey(string $key): self
    {
        return $this->state(fn (): array => ['key' => $key]);
    }

    public function open(): self
    {
        return $this->state(fn (): array => ['state' => FormState::Open]);
    }

    public function closed(): self
    {
        return $this->state(fn (): array => ['state' => FormState::Closed, 'closed_at' => now()->toImmutable()]);
    }

    public function mailingTo(?string $address): self
    {
        return $this->state(fn (): array => ['mail_to' => $address]);
    }
}
