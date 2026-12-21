<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Forms;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

/**
 * An optional line of text in a form of its own, with a key and label of its own, last in the form.
 *
 * @extends Factory<FormField>
 */
final class FormFieldFactory extends Factory
{
    protected $model = FormField::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = $this->faker->unique()->numberBetween(1, 1_000_000);

        return [
            'form_id' => Form::factory(),
            'key' => 'veld-'.$number,
            'kind' => FieldKind::ShortText,
            'label' => 'Veld '.$number,
            'settings' => [],
            'position' => $number,
        ];
    }

    public function withKey(string $key): self
    {
        return $this->state(fn (): array => ['key' => $key]);
    }

    public function atPosition(int $position): self
    {
        return $this->state(fn (): array => ['position' => $position]);
    }

    public function removed(): self
    {
        return $this->state(fn (): array => ['removed_at' => now()->toImmutable()]);
    }
}
