<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSubmission;

it('reads the submissions whose mail is due: not mailed, its moment come and claimed by no one', function (): void {
    $now = CarbonImmutable::parse('2026-12-21 10:00:00');

    $new = FormSubmission::factory()->create(['next_attempt_at' => $now]);
    $past = FormSubmission::factory()->failed(MailFailure::NoConnection)->create(['next_attempt_at' => $now->subMinute()]);
    $lapsedClaim = FormSubmission::factory()->create(['next_attempt_at' => $now->subHour(), 'claimed_until' => $now->subSecond()]);
    FormSubmission::factory()->failed(MailFailure::NoConnection)->create(['next_attempt_at' => $now->addMinute()]);
    FormSubmission::factory()->create(['next_attempt_at' => $now->subHour(), 'claimed_until' => $now->addMinutes(5)]);
    FormSubmission::factory()->create(['next_attempt_at' => $now->subHour(), 'mailed_at' => $now->subMinutes(30)]);

    expect(FormSubmission::query()->due($now)->orderBy('id')->pluck('id')->all())->toBe([$new->id, $past->id, $lapsedClaim->id]);
});

it('reads the submissions held back because their mail failed', function (): void {
    $held = FormSubmission::factory()->failed(MailFailure::Refused)->create();
    FormSubmission::factory()->create();
    FormSubmission::factory()->failed(MailFailure::Refused)->create(['mailed_at' => now()]);

    expect(FormSubmission::query()->held()->pluck('id')->all())->toBe([$held->id]);
});

it('reads the submissions not mailed that came in before a moment', function (): void {
    $moment = CarbonImmutable::parse('2026-11-21 10:00:00');

    $old = FormSubmission::factory()->create(['created_at' => $moment->subSecond()]);
    FormSubmission::factory()->create(['created_at' => $moment]);
    FormSubmission::factory()->create(['created_at' => $moment->subDay(), 'mailed_at' => $moment]);

    expect(FormSubmission::query()->unmailedSince($moment)->pluck('id')->all())->toBe([$old->id]);
});

it('counts the submissions per form', function (): void {
    $contact = Form::factory()->create();
    $booking = Form::factory()->create();
    FormSubmission::factory()->for($contact)->count(2)->create();
    FormSubmission::factory()->for($booking)->create();

    expect(FormSubmission::query()->countPerForm())->toBe([$contact->id => 2, $booking->id => 1])
        ->and(FormSubmission::query()->ofForm($booking->id)->countPerForm())->toBe([$booking->id => 1])
        ->and(FormSubmission::query()->held()->countPerForm())->toBe([]);
});

it('sums up the submissions per form: how many, the first that came in and the last tried', function (): void {
    $this->freezeSecond();
    $form = Form::factory()->create();
    FormSubmission::factory()->for($form)->failed(MailFailure::Refused, attempts: 1)->create(['created_at' => now()->subDay(), 'last_attempt_at' => now()->subHour()]);
    FormSubmission::factory()->for($form)->failed(MailFailure::Refused, attempts: 1)->create(['created_at' => now()->subHours(2), 'last_attempt_at' => now()->subMinute()]);

    expect(FormSubmission::query()->held()->summaryPerForm())->toEqual([
        $form->id => ['count' => 2, 'oldest' => CarbonImmutable::now()->subDay(), 'lastAttemptAt' => CarbonImmutable::now()->subMinute()],
    ]);
});
