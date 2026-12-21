<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Actions\ListHeldSubmissions;
use Made\CmsPackage\Forms\Data\HeldSubmissions;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSubmission;

beforeEach(function (): void {
    $this->freezeSecond();
});

it('says per form how many submissions wait for a mail that failed, since when, and why it last failed', function (): void {
    $contact = Form::factory()->create();
    $booking = Form::factory()->create();
    FormSubmission::factory()->for($contact)->failed(MailFailure::NoConnection, attempts: 3)->create([
        'created_at' => now()->subDays(2),
        'last_attempt_at' => now()->subHours(3),
    ]);
    FormSubmission::factory()->for($contact)->failed(MailFailure::Refused, attempts: 1)->create([
        'created_at' => now()->subHour(),
        'last_attempt_at' => now()->subMinutes(20),
    ]);
    FormSubmission::factory()->for($booking)->failed(MailFailure::NoAddress, attempts: 2)->create([
        'created_at' => now()->subDay(),
        'last_attempt_at' => now()->subHour(),
    ]);

    expect(ListHeldSubmissions::run())->toEqual([
        $contact->id => new HeldSubmissions($contact->id, 2, CarbonImmutable::now()->subDays(2), CarbonImmutable::now()->subMinutes(20), MailFailure::Refused),
        $booking->id => new HeldSubmissions($booking->id, 1, CarbonImmutable::now()->subDay(), CarbonImmutable::now()->subHour(), MailFailure::NoAddress),
    ]);
});

it('leaves out what was never tried yet', function (): void {
    FormSubmission::factory()->create();

    expect(ListHeldSubmissions::run())->toBe([]);
});
