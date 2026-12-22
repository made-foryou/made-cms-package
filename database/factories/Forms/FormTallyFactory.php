<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Forms;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Forms\Enums\SubmissionOutcome;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormTally;

/**
 * One submission a form of its own got today, just now.
 *
 * @extends Factory<FormTally>
 */
final class FormTallyFactory extends Factory
{
    protected $model = FormTally::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'form_id' => Form::factory(),
            'day' => now()->toDateString(),
            'outcome' => SubmissionOutcome::Received,
            'count' => 1,
            'last_at' => now()->toImmutable(),
        ];
    }
}
