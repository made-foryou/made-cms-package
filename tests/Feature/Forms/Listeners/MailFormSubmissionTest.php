<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Forms\Actions\ReceiveSubmission;
use Made\CmsPackage\Forms\Data\Submission;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Forms\Notifications\ConfirmationNotification;
use Made\CmsPackage\Forms\Notifications\SubmissionNotification;
use Made\CmsPackage\Tests\Fixtures\Mail\FailingTransport;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function (): void {
    config(['app.url' => 'https://example.org', 'made-cms-package.forms.mail_to' => null]);
});

/**
 * Sends an open form that mails to info@example.org, with the address r.bakker@example.com.
 */
function sendConfirmingForm(bool $confirms = true, string $page = '/contact'): FormSubmission
{
    $form = Form::factory()->open()->mailingTo('info@example.org')->create(['confirms' => $confirms]);
    FormField::factory()->for($form)->withKey('e-mailadres')->create(['kind' => FieldKind::Email, 'settings' => []]);

    return ReceiveSubmission::run(new Submission($form, ['e-mailadres' => 'r.bakker@example.com'], $page, '192.0.2.10'));
}

it('mails the submission and then the confirmation, once the answer is sent', function (): void {
    Notification::fake();
    $submission = sendConfirmingForm();

    Notification::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemand(SubmissionNotification::class, fn (SubmissionNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'info@example.org');
    Notification::assertSentOnDemand(ConfirmationNotification::class, fn (ConfirmationNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'r.bakker@example.com');
    expect(FormSubmission::query()->whereKey($submission->id)->exists())->toBeFalse();
});

it('never puts the page the visitor names in the confirmation, only in the mail to the form', function (): void {
    Notification::fake();
    sendConfirmingForm(page: '/uw-rekening-is-geblokkeerd-bel-0900-1234');

    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemand(SubmissionNotification::class, fn (SubmissionNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => str_contains((string) $notification->toMail($notifiable)->render(), 'bel-0900-1234'));
    Notification::assertSentOnDemand(ConfirmationNotification::class, function (ConfirmationNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool {
        $mail = $notification->toMail($notifiable);

        return ! str_contains((string) $mail->render(), 'bel-0900-1234')
            && ! str_contains(view($mail->view['text'], $mail->data())->render(), 'bel-0900-1234');
    });
});

it('sends no confirmation when the visitor gets none', function (): void {
    Notification::fake();
    sendConfirmingForm(confirms: false);

    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemandTimes(SubmissionNotification::class, 1);
    Notification::assertCount(1);
});

it('keeps the submission when its mail fails, and still tries the confirmation', function (): void {
    Log::spy();
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Connection refused.')));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    $submission = sendConfirmingForm();

    app(DeferredCallbackCollection::class)->invoke();

    expect($submission->fresh())
        ->attempts->toBe(1)
        ->last_failure->toBe(MailFailure::NoConnection);
    Log::shouldHaveReceived('warning')->with('Made CMS could not send a visitor the confirmation of a submission.', Mockery::any())->once();
});
