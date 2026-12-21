<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Forms\Actions\ConfirmSubmission;
use Made\CmsPackage\Forms\Data\Confirmation;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Notifications\ConfirmationNotification;
use Made\CmsPackage\Tests\Fixtures\Mail\FailingTransport;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function (): void {
    config(['app.name' => 'Tafeltennisclub Voorbeeld', 'app.url' => 'https://example.org', 'made-cms-package.forms.mail_to' => null]);
});

/**
 * An open form that mails to info@example.org, with a field for an e-mail address.
 */
function confirmingForm(): Form
{
    $form = Form::factory()->open()->mailingTo('info@example.org')->create(['name' => 'Contact', 'purpose' => 'We gebruiken je gegevens om je vraag te beantwoorden.']);
    FormField::factory()->for($form)->withKey('e-mailadres')->create(['kind' => FieldKind::Email, 'settings' => []]);

    return $form;
}

it('confirms to the address the visitor gave, from the site, and a reply goes to whoever the form mails to', function (): void {
    Notification::fake();
    $this->freezeSecond();
    $form = confirmingForm();

    expect(ConfirmSubmission::run(new Confirmation($form->id, ['e-mailadres' => 'r.bakker@example.com'], '/contact')))->toBeTrue();

    Notification::assertSentOnDemand(ConfirmationNotification::class, fn (ConfirmationNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'r.bakker@example.com'
        && $notification->site === 'Tafeltennisclub Voorbeeld'
        && $notification->host === 'example.org'
        && $notification->siteUrl === 'https://example.org/'
        && $notification->mail->formName === 'Contact'
        && $notification->mail->purpose === 'We gebruiken je gegevens om je vraag te beantwoorden.'
        && $notification->mail->pageUrl === 'https://example.org/contact'
        && $notification->mail->sentAt->equalTo(now())
        && $notification->mail->replyTo === 'info@example.org');
});

it('confirms nothing without an address of the visitor, or once the form is gone', function (int $formId, array $answers): void {
    Notification::fake();

    expect(ConfirmSubmission::run(new Confirmation($formId, $answers, null)))->toBeFalse();

    Notification::assertNothingSent();
})->with([
    'no address' => [fn (): int => confirmingForm()->id, ['e-mailadres' => null]],
    'the form is gone' => [fn (): int => missingId(), ['e-mailadres' => 'r.bakker@example.com']],
]);

it('tries a confirmation once, and writes a line in the log without the address when it fails', function (): void {
    Log::spy();
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Connection could not be established for r.bakker@example.com.')));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    $form = confirmingForm();

    expect(ConfirmSubmission::run(new Confirmation($form->id, ['e-mailadres' => 'r.bakker@example.com'], '/contact')))->toBeFalse();

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool => $context === ['form' => $form->id, 'reason' => 'no_connection']);
});
