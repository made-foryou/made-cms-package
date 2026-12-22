<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;
use Made\CmsPackage\Forms\Actions\PruneHeldSubmissions;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSubmission;

it('removes what could not be mailed in the days a submission is kept, and says how many', function (): void {
    $form = Form::factory()->create();
    $old = FormSubmission::factory()->for($form)->failed(MailFailure::Refused, attempts: 120)->create(['created_at' => now()->subDays(PruneHeldSubmissions::KEEP_DAYS)->subMinute()]);
    $recent = FormSubmission::factory()->for($form)->failed(MailFailure::Refused, attempts: 110)->create(['created_at' => now()->subDays(PruneHeldSubmissions::KEEP_DAYS)->addMinute()]);

    expect(PruneHeldSubmissions::run())->toBe(1)
        ->and(FormSubmission::query()->whereKey($old->id)->exists())->toBeFalse()
        ->and(FormSubmission::query()->whereKey($recent->id)->exists())->toBeTrue();
});

it('writes in the log which forms lost a submission, without what was sent', function (): void {
    Log::spy();
    $form = Form::factory()->create();
    FormSubmission::factory()->for($form)->count(2)->create(['created_at' => now()->subDays(PruneHeldSubmissions::KEEP_DAYS + 1)]);

    PruneHeldSubmissions::run();

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool => $context === ['forms' => [$form->id => 2]]);
});

it('writes nothing in the log when nothing goes', function (): void {
    Log::spy();

    expect(PruneHeldSubmissions::run())->toBe(0);

    Log::shouldNotHaveReceived('warning');
});
