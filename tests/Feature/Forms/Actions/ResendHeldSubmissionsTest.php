<?php

declare(strict_types=1);

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Forms\Actions\ListHeldSubmissions;
use Made\CmsPackage\Forms\Actions\ResendHeldSubmissions;
use Made\CmsPackage\Forms\Data\ResendResult;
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

    expect(ResendHeldSubmissions::run($this->form->id))->toEqual(new ResendResult(mailed: 3, failed: 0, busy: false))
        ->and($late->fresh())->toBeNull()
        ->and($other->fresh()?->next_attempt_at)->toEqual(now()->addMinutes(5)->toImmutable());
});

it('leaves a submission another round is mailing', function (): void {
    Notification::fake();
    $claimed = FormSubmission::factory()->for($this->form)->failed(MailFailure::NoConnection)->create(['claimed_until' => now()->addMinutes(5)]);

    expect(ResendHeldSubmissions::run($this->form->id))->toEqual(new ResendResult(mailed: 0, failed: 0, busy: true))
        ->and($claimed->fresh()?->next_attempt_at)->toEqual(now()->addMinutes(5)->toImmutable());
    Notification::assertNothingSent();
});

it('stops at a mail server out of reach, and every submission still waits', function (): void {
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Connection refused')));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    FormSubmission::factory()->for($this->form)->failed(MailFailure::NoConnection)->count(2)->create();
    FormSubmission::factory()->for($this->form)->create(['next_attempt_at' => now()->subHour()]);
    FormSubmission::factory()->for($this->form)->create(['next_attempt_at' => now()->subMinutes(30)]);

    expect(ResendHeldSubmissions::run($this->form->id))->toEqual(new ResendResult(mailed: 0, failed: 1, busy: false))
        ->and(ListHeldSubmissions::run()[$this->form->id]->count)->toBe(4);
});

it('never puts off the next scheduled attempt, however often an editor tries', function (): void {
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Connection refused')));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    $planned = FormSubmission::factory()->for($this->form)->failed(MailFailure::NoConnection, attempts: 2)->create(['next_attempt_at' => now()->addMinutes(40)]);

    ResendHeldSubmissions::run($this->form->id);
    ResendHeldSubmissions::run($this->form->id);

    expect($planned->fresh())
        ->attempts->toBe(2)
        ->last_attempt_at->toEqual(now()->toImmutable())
        ->next_attempt_at->toEqual(now()->addMinutes(40)->toImmutable());

    $planned->update(['next_attempt_at' => now()->subDay()]);
    ResendHeldSubmissions::run($this->form->id);

    expect($planned->fresh()?->next_attempt_at)->toEqual(now()->addMinutes(5)->toImmutable());
});

it('starts the schedule with a first attempt by hand', function (): void {
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Connection refused')));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    $late = FormSubmission::factory()->for($this->form)->create(['next_attempt_at' => now()->subHour()]);

    ResendHeldSubmissions::run($this->form->id);

    expect($late->fresh())->attempts->toBe(1)->next_attempt_at->toEqual(now()->addMinutes(5)->toImmutable());
});

it('starts no mail after its seconds and leaves the rest to the next scheduled round', function (): void {
    Notification::fake();
    Event::listen(QueryExecuted::class, function (QueryExecuted $query): void {
        // Every mail that went takes ten seconds.
        if (str_starts_with($query->sql, 'delete from')) {
            $this->travel(10)->seconds();
        }
    });
    FormSubmission::factory()->for($this->form)->failed(MailFailure::NoConnection, attempts: 3)->count(4)->create([
        'last_attempt_at' => now()->subHour(),
        'next_attempt_at' => now()->addHours(5),
    ]);

    expect(ResendHeldSubmissions::run($this->form->id))->toEqual(new ResendResult(mailed: 2, failed: 0, busy: false))
        ->and(FormSubmission::query()->due(now()->toImmutable())->count())->toBe(2);
});
