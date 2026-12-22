<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Made\CmsPackage\Forms\Actions\ListHeldSubmissions;
use Made\CmsPackage\Forms\Actions\MailDueSubmissions;
use Made\CmsPackage\Forms\Data\HeldSubmissions;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Tests\Fixtures\Mail\FailingTransport;
use Symfony\Component\Mailer\Exception\TransportException;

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
        $contact->id => new HeldSubmissions($contact->id, 2, CarbonImmutable::now()->subDays(2), CarbonImmutable::now()->subMinutes(20), MailFailure::Refused, false),
        $booking->id => new HeldSubmissions($booking->id, 1, CarbonImmutable::now()->subDay(), CarbonImmutable::now()->subHour(), MailFailure::NoAddress, false),
    ]);
});

it('counts a submission whose first attempt is more than ten minutes late: then the scheduler does not run', function (): void {
    $form = Form::factory()->create();
    FormSubmission::factory()->for($form)->create(['created_at' => now()->subMinutes(11), 'next_attempt_at' => now()->subMinutes(11)]);

    expect(ListHeldSubmissions::run())->toEqual([
        $form->id => new HeldSubmissions($form->id, 1, CarbonImmutable::now()->subMinutes(11), null, null, true),
    ]);
});

it('names the last failure of a form that also has a submission that was never tried', function (): void {
    $form = Form::factory()->create();
    FormSubmission::factory()->for($form)->create(['created_at' => now()->subDay(), 'next_attempt_at' => now()->subDay()]);
    FormSubmission::factory()->for($form)->failed(MailFailure::Refused, attempts: 1)->create([
        'created_at' => now()->subHour(),
        'last_attempt_at' => now()->subMinutes(20),
    ]);

    expect(ListHeldSubmissions::run())->toEqual([
        $form->id => new HeldSubmissions($form->id, 2, CarbonImmutable::now()->subDay(), CarbonImmutable::now()->subMinutes(20), MailFailure::Refused, true),
    ]);
});

it('leaves out what is not late yet', function (): void {
    FormSubmission::factory()->create(['next_attempt_at' => now()->subMinutes(10)]);

    expect(ListHeldSubmissions::run())->toBe([]);
});

it('knows the scheduler stands still after a failed attempt too, and not while its rounds end at a mail server out of reach', function (): void {
    $form = Form::factory()->create();
    FormSubmission::factory()->for($form)->failed(MailFailure::NoConnection)->create(['next_attempt_at' => now()->subDays(3)]);

    expect(ListHeldSubmissions::run()[$form->id]->schedulerStopped)->toBeTrue();

    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Connection refused')));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing', 'made-cms-package.forms.mail_to' => 'info@example.org']);
    $rest = FormSubmission::factory()->for($form)->failed(MailFailure::NoConnection)->create(['next_attempt_at' => now()->subDays(2)]);
    MailDueSubmissions::run();

    expect($rest->fresh()?->next_attempt_at)->toEqual(now()->subDays(2)->toImmutable())
        ->and(ListHeldSubmissions::run()[$form->id]->schedulerStopped)->toBeFalse();

    $this->travel(11)->minutes();

    expect(ListHeldSubmissions::run()[$form->id]->schedulerStopped)->toBeTrue();
});
