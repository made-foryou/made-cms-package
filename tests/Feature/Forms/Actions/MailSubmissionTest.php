<?php

declare(strict_types=1);

use Illuminate\Encryption\Encrypter;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Forms\Actions\MailSubmission;
use Made\CmsPackage\Forms\Data\AnsweredField;
use Made\CmsPackage\Forms\Data\MailAttempt;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Enums\ShortTextContent;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Forms\Notifications\SubmissionNotification;
use Made\CmsPackage\Tests\Fixtures\Mail\FailingTransport;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;

beforeEach(function (): void {
    config(['app.url' => 'https://example.org', 'made-cms-package.forms.mail_to' => null]);
});

/**
 * A submission to a contact form that mails to info@example.org, with a name, an address and a message, sent from the
 * page /contact; the form removed its field for a phone number since.
 */
function heldSubmission(?string $mailTo = 'info@example.org'): FormSubmission
{
    $form = Form::factory()->open()->mailingTo($mailTo)->create(['name' => 'Contact']);
    FormField::factory()->for($form)->withKey('naam')->atPosition(0)->create(['label' => 'Naam', 'settings' => ['content' => ShortTextContent::Name->value]]);
    FormField::factory()->for($form)->withKey('e-mailadres')->atPosition(1)->create(['label' => 'E-mailadres', 'kind' => FieldKind::Email, 'settings' => []]);
    FormField::factory()->for($form)->withKey('telefoon')->atPosition(2)->removed()->create(['label' => 'Telefoon', 'kind' => FieldKind::Phone, 'settings' => []]);
    FormField::factory()->for($form)->withKey('bericht')->atPosition(3)->create(['label' => 'Bericht', 'kind' => FieldKind::LongText, 'settings' => []]);

    return FormSubmission::factory()->for($form)->withAnswers([
        'naam' => 'R. Bakker',
        'e-mailadres' => 'r.bakker@example.com',
        'telefoon' => '06 12345678',
        'bericht' => 'Is de zaal vrij?',
    ])->create(['sent_from' => '/contact']);
}

/**
 * Lets every mail fail as the transport would.
 */
function failMailWith(Throwable $failure): void
{
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport($failure));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
}

it('mails the submission to whoever the form mails to, and keeps it no longer', function (): void {
    Notification::fake();
    $this->freezeSecond();
    $submission = heldSubmission();

    expect(MailSubmission::run($submission->id))->toEqual(new MailAttempt(sent: true));

    Notification::assertSentOnDemand(SubmissionNotification::class, function (SubmissionNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($submission): bool {
        return $notifiable->routes['mail'] === 'info@example.org'
            && $notification->locale === 'nl'
            && $notification->mail->formName === 'Contact'
            && $notification->mail->sender->name === 'R. Bakker'
            && $notification->mail->sender->email === 'r.bakker@example.com'
            && $notification->mail->pageUrl === 'https://example.org/contact'
            && $notification->mail->receivedAt->equalTo($submission->created_at)
            && $notification->mail->fields == [
                new AnsweredField('Naam', FieldKind::ShortText, ['content' => 'name'], 'R. Bakker'),
                new AnsweredField('E-mailadres', FieldKind::Email, [], 'r.bakker@example.com'),
                new AnsweredField('Telefoon', FieldKind::Phone, [], '06 12345678'),
                new AnsweredField('Bericht', FieldKind::LongText, [], 'Is de zaal vrij?'),
            ];
    });
    expect(FormSubmission::query()->whereKey($submission->id)->exists())->toBeFalse();
});

it('mails the default address of the moment when the form has none of its own', function (): void {
    Notification::fake();
    config(['made-cms-package.forms.mail_to' => 'secretariaat@example.org']);

    MailSubmission::run(heldSubmission(mailTo: null)->id);

    Notification::assertSentOnDemand(SubmissionNotification::class, fn (SubmissionNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'secretariaat@example.org');
});

it('leaves out a field the form got after the submission came in', function (): void {
    Notification::fake();
    $submission = heldSubmission();
    FormField::factory()->for($submission->form)->withKey('nieuwsbrief')->atPosition(4)->create(['kind' => FieldKind::Checkbox, 'settings' => []]);

    MailSubmission::run($submission->id);

    Notification::assertSentOnDemand(SubmissionNotification::class, fn (SubmissionNotification $notification): bool => count($notification->mail->fields) === 4);
});

it('keeps the submission and tries again later when the mail fails, and says why', function (Throwable $failure, MailFailure $reason): void {
    $this->freezeSecond();
    failMailWith($failure);
    $submission = heldSubmission();

    expect(MailSubmission::run($submission->id))->toEqual(new MailAttempt(sent: false, failure: $reason));

    expect($submission->fresh())
        ->attempts->toBe(1)
        ->last_failure->toBe($reason)
        ->last_attempt_at->toEqual(now()->toImmutable())
        ->next_attempt_at->toEqual(now()->addMinutes(5)->toImmutable())
        ->claimed_until->toBeNull()
        ->answers->toBeStoredAs(['naam' => 'R. Bakker', 'e-mailadres' => 'r.bakker@example.com', 'telefoon' => '06 12345678', 'bericht' => 'Is de zaal vrij?']);
})->with([
    'the mail server cannot be reached' => [fn (): Throwable => new TransportException('Connection could not be established with host "mail.example.org:587".'), MailFailure::NoConnection],
    'the mail server is busy' => [fn (): Throwable => new UnexpectedResponseException('Expected response code "250" but got code "421".', 421), MailFailure::NoConnection],
    'the mail server refuses the mail' => [fn (): Throwable => new UnexpectedResponseException('Expected response code "250" but got code "550".', 550), MailFailure::Refused],
    'something else goes wrong' => [fn (): Throwable => new RuntimeException('The view cannot be found.'), MailFailure::Other],
]);

it('keeps the submission and lets it go back in line when its mail cannot be made', function (): void {
    Notification::fake();
    $this->freezeSecond();
    $submission = heldSubmission();
    // As after a new APP_KEY without the old one in APP_PREVIOUS_KEYS: the answers can no longer be read.
    $anotherKey = new Encrypter(Encrypter::generateKey('aes-256-cbc'), 'aes-256-cbc');
    DB::table('cms_form_submissions')->where('id', $submission->id)->update(['answers' => $anotherKey->encryptString('{"naam":"R. Bakker"}')]);

    expect(MailSubmission::run($submission->id))->toEqual(new MailAttempt(sent: false, failure: MailFailure::Other));

    Notification::assertNothingSent();
    expect($submission->fresh())
        ->attempts->toBe(1)
        ->last_failure->toBe(MailFailure::Other)
        ->next_attempt_at->toEqual(now()->addMinutes(5)->toImmutable())
        ->claimed_until->toBeNull();
});

it('keeps the submission when there is no address to mail it to', function (): void {
    Notification::fake();
    $submission = heldSubmission(mailTo: null);

    expect(MailSubmission::run($submission->id))->toEqual(new MailAttempt(sent: false, failure: MailFailure::NoAddress));

    Notification::assertNothingSent();
    expect($submission->fresh())
        ->attempts->toBe(1)
        ->last_failure->toBe(MailFailure::NoAddress);
});

it('tries again after five minutes, then after an hour, then every six hours', function (int $attempts, int $minutes): void {
    $this->freezeSecond();
    failMailWith(new TransportException('Connection refused.'));
    $submission = heldSubmission();
    $submission->update(['attempts' => $attempts - 1]);

    MailSubmission::run($submission->id);

    expect($submission->fresh())
        ->attempts->toBe($attempts)
        ->next_attempt_at->toEqual(now()->addMinutes($minutes)->toImmutable());
})->with([
    'the first attempt' => [1, 5],
    'the second' => [2, 60],
    'the third' => [3, 360],
    'the tenth' => [10, 360],
]);

it('writes a line in the log for every failed attempt, with the kind of failure but without the answers or an address', function (): void {
    Log::spy();
    failMailWith(new UnexpectedResponseException('Expected response code "250" but got code "550", with message "550 5.1.1 <info@example.org>: Recipient address rejected".', 550));
    $submission = heldSubmission();

    MailSubmission::run($submission->id);

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) use ($submission): bool {
        $logged = $message.json_encode($context);

        return $context['form'] === $submission->form_id
            && $context['submission'] === $submission->id
            && $context['attempt'] === 1
            && $context['reason'] === 'refused'
            && $context['exception'] === UnexpectedResponseException::class
            && $context['code'] === 550
            && ! str_contains($logged, 'example.org')
            && ! str_contains($logged, 'example.com')
            && ! str_contains($logged, 'R. Bakker')
            && ! str_contains($logged, 'zaal');
    });
});

it('leaves a submission alone that is not due, that another round has claimed or that is gone', function (array $state): void {
    Notification::fake();
    $submission = heldSubmission();
    $submission->update($state);

    expect(MailSubmission::run($submission->id))->toEqual(new MailAttempt(sent: false));

    Notification::assertNothingSent();
    expect($submission->fresh())->not->toBeNull();
})->with([
    'not due yet' => [fn (): array => ['next_attempt_at' => now()->addMinute()]],
    'claimed by another round' => [fn (): array => ['claimed_until' => now()->addMinute()]],
]);

it('leaves alone a submission that is not there', function (): void {
    Notification::fake();

    expect(MailSubmission::run(missingId()))->toEqual(new MailAttempt(sent: false));

    Notification::assertNothingSent();
});

it('takes over a submission whose round stopped halfway', function (): void {
    Notification::fake();
    $submission = heldSubmission();
    $submission->update(['claimed_until' => now()->subSecond()]);

    MailSubmission::run($submission->id);

    Notification::assertSentOnDemandTimes(SubmissionNotification::class, 1);
});
