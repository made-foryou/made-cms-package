<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Forms\Actions\MailDueSubmissions;
use Made\CmsPackage\Forms\Data\MailRound;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Forms\Notifications\SubmissionNotification;
use Made\CmsPackage\Tests\Fixtures\Mail\FailingTransport;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function (): void {
    config(['made-cms-package.forms.mail_to' => null]);
});

it('mails every submission whose attempt has come', function (): void {
    Notification::fake();
    $form = Form::factory()->open()->mailingTo('info@example.org')->create();
    FormSubmission::factory()->for($form)->create(['next_attempt_at' => now()->subMinute()]);
    FormSubmission::factory()->for($form)->create(['next_attempt_at' => now()->subHour()]);
    $notYet = FormSubmission::factory()->for($form)->create(['next_attempt_at' => now()->addMinute()]);

    expect(MailDueSubmissions::run())->toEqual(new MailRound(mailed: 2, failed: 0, stopped: false));

    Notification::assertSentOnDemandTimes(SubmissionNotification::class, 2);
    expect(FormSubmission::query()->pluck('id')->all())->toBe([$notYet->id]);
});

it('goes on after a submission that has no address to go to', function (): void {
    Notification::fake();
    FormSubmission::factory()->for(Form::factory()->open()->mailingTo(null))->create(['next_attempt_at' => now()->subHour()]);
    FormSubmission::factory()->for(Form::factory()->open()->mailingTo('info@example.org'))->create(['next_attempt_at' => now()->subMinute()]);

    expect(MailDueSubmissions::run())->toEqual(new MailRound(mailed: 1, failed: 1, stopped: false));
});

it('stops the round once the mail server cannot be reached, so the rest waits for the next, the longest waiting first', function (): void {
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Connection refused.')));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    $form = Form::factory()->open()->mailingTo('info@example.org')->create();
    $second = FormSubmission::factory()->for($form)->create(['next_attempt_at' => now()->subMinute()]);
    $first = FormSubmission::factory()->for($form)->create(['next_attempt_at' => now()->subHour()]);

    expect(MailDueSubmissions::run())->toEqual(new MailRound(mailed: 0, failed: 1, stopped: true));

    expect($first->fresh()?->last_failure)->toBe(MailFailure::NoConnection)
        ->and($second->fresh()?->attempts)->toBe(0);
});

it('mails no more than one round holds', function (): void {
    Notification::fake();
    FormSubmission::factory()->for(Form::factory()->open()->mailingTo('info@example.org'))->count(MailDueSubmissions::ROUND_LIMIT + 1)->create(['next_attempt_at' => now()->subMinute()]);

    expect(MailDueSubmissions::run()->mailed)->toBe(MailDueSubmissions::ROUND_LIMIT)
        ->and(FormSubmission::query()->count())->toBe(1);
});

it('mails only the submissions of one form when asked, up to a limit', function (): void {
    Notification::fake();
    $form = Form::factory()->open()->mailingTo('info@example.org')->create();
    FormSubmission::factory()->for($form)->count(3)->create(['next_attempt_at' => now()->subMinute()]);
    $other = FormSubmission::factory()->for(Form::factory()->open()->mailingTo('info@example.org'))->create(['next_attempt_at' => now()->subHour()]);

    expect(MailDueSubmissions::run($form->id, 2))->toEqual(new MailRound(mailed: 2, failed: 0, stopped: false))
        ->and(FormSubmission::query()->ofForm($form->id)->count())->toBe(1)
        ->and($other->fresh())->not->toBeNull();
});
