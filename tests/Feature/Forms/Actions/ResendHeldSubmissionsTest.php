<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Forms\Actions\ListHeldSubmissions;
use Made\CmsPackage\Forms\Actions\ResendHeldSubmissions;
use Made\CmsPackage\Forms\Data\MailRound;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Tests\Fixtures\Mail\FailingTransport;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function (): void {
    $this->freezeSecond();
    $this->form = Form::factory()->open()->mailingTo('info@example.org')->create();
});

it('mails the waiting submissions of the form at once, and no other', function (): void {
    Notification::fake();
    FormSubmission::factory()->for($this->form)->failed(MailFailure::NoConnection, attempts: 4)->count(2)->create();
    $late = FormSubmission::factory()->for($this->form)->create(['next_attempt_at' => now()->subHour()]);
    $other = FormSubmission::factory()->for(Form::factory()->open()->mailingTo('info@example.org'))->failed(MailFailure::NoConnection)->create();

    expect(ResendHeldSubmissions::run($this->form->id))->toEqual(new MailRound(mailed: 3, failed: 0, stopped: false))
        ->and($late->fresh())->toBeNull()
        ->and($other->fresh()?->next_attempt_at)->toEqual(now()->addMinutes(5)->toImmutable());
});

it('leaves a submission another round is mailing', function (): void {
    Notification::fake();
    $claimed = FormSubmission::factory()->for($this->form)->failed(MailFailure::NoConnection)->create(['claimed_until' => now()->addMinutes(5)]);

    expect(ResendHeldSubmissions::run($this->form->id))->toEqual(new MailRound(mailed: 0, failed: 0, stopped: false))
        ->and($claimed->fresh()?->next_attempt_at)->toEqual(now()->addMinutes(5)->toImmutable());
    Notification::assertNothingSent();
});

it('stops at a mail server out of reach, and every submission still waits', function (): void {
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Connection refused')));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    FormSubmission::factory()->for($this->form)->failed(MailFailure::NoConnection)->count(2)->create();
    FormSubmission::factory()->for($this->form)->create(['next_attempt_at' => now()->subHour()]);
    FormSubmission::factory()->for($this->form)->create(['next_attempt_at' => now()->subMinutes(30)]);

    expect(ResendHeldSubmissions::run($this->form->id))->toEqual(new MailRound(mailed: 0, failed: 1, stopped: true))
        ->and(ListHeldSubmissions::run()[$this->form->id]->count)->toBe(4);
});
