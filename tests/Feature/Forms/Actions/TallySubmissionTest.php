<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Actions\TallySubmission;
use Made\CmsPackage\Forms\Enums\SubmissionOutcome;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormTally;

it('keeps one row per form, day and outcome, and when the last came in', function (): void {
    [$contact, $trial] = Form::factory()->count(2)->create()->all();
    $this->travelTo('2026-12-22 09:00:00');
    TallySubmission::run($contact->id, SubmissionOutcome::Received);
    TallySubmission::run($trial->id, SubmissionOutcome::Received);
    $this->travelTo('2026-12-22 14:12:00');
    TallySubmission::run($contact->id, SubmissionOutcome::Received);

    $tallies = FormTally::query()->received();

    expect(FormTally::query()->count())->toBe(2)
        ->and($tallies->summaryPerForm()[$contact->id]['count'])->toBe(2)
        ->and($tallies->summaryPerForm()[$contact->id]['lastAt']->toDateTimeString())->toBe('2026-12-22 14:12:00')
        ->and($tallies->summaryPerForm()[$trial->id]['count'])->toBe(1);
});

it('takes its counts along when the form goes', function (): void {
    $form = Form::factory()->create();
    TallySubmission::run($form->id, SubmissionOutcome::Received);
    $form->delete();

    expect(FormTally::query()->count())->toBe(0);
});
