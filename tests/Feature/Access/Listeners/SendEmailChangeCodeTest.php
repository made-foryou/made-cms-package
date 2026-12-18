<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Actions\RequestEmailChange;
use Made\CmsPackage\Access\Data\EmailChangeRequest;
use Made\CmsPackage\Access\Events\EmailChangeRequested;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\EmailChangeCodeNotification;

beforeEach(function (): void {
    Notification::fake();
    config([
        'app.url' => 'https://www.example.org',
        'app.name' => 'Voorbeeldsite',
        'mail.from' => ['address' => 'website@example.org', 'name' => 'Voorbeeldsite'],
    ]);
    $this->travelTo(now()->setDate(2026, 11, 6)->setTime(14, 2));
    $this->editor = Editor::factory()->create(['email' => 'current@example.org', 'name' => 'Sanne de Vries']);
});

/**
 * Asks for a code on the new address and returns the code that was mailed.
 */
function requestCodeForNewAddress(Editor $editor, string $email = 'new@example.org'): ?string
{
    $code = null;
    Event::listen(EmailChangeRequested::class, function (EmailChangeRequested $event) use (&$code): void {
        $code = $event->issued->code;
    });

    RequestEmailChange::run(new EmailChangeRequest($editor, $email, 'browser-binding'));

    app(DeferredCallbackCollection::class)->invoke();

    return $code;
}

function emailChangeCodeMail(): array
{
    $sent = null;

    Notification::assertSentOnDemand(EmailChangeCodeNotification::class, function (EmailChangeCodeNotification $notification) use (&$sent): bool {
        $sent = $notification;

        return true;
    });

    $mail = $sent->toMail(new AnonymousNotifiable);

    return [$mail, (string) $mail->render(), view($mail->view['text'], $mail->data())->render()];
}

it('mails the code to the new address once the answer is sent, never to the old one', function (): void {
    RequestEmailChange::run(new EmailChangeRequest($this->editor, 'new@example.org', 'browser-binding'));

    Notification::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemandTimes(EmailChangeCodeNotification::class, 1);
    Notification::assertSentOnDemand(
        EmailChangeCodeNotification::class,
        fn (EmailChangeCodeNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'new@example.org'
            && $notification->email === 'new@example.org'
            && $notification->site === 'Voorbeeldsite'
            && $notification->locale === 'nl',
    );
});

it('mails nothing when the new address has an account', function (): void {
    Editor::factory()->create(['email' => 'taken@example.org']);

    requestCodeForNewAddress($this->editor, 'taken@example.org');

    Notification::assertNothingSent();
});

it('puts the code in the subject and the mail, with how long it works, but no name, device or way to log in', function (): void {
    $code = (string) requestCodeForNewAddress($this->editor);
    [$first, $second] = str_split($code, 3);

    [$mail, $html, $text] = emailChangeCodeMail();

    expect($mail->subject)->toBe("{$first} {$second} bevestigt je nieuwe e-mailadres")
        ->and($mail->from)->toBe(['website@example.org', 'Made CMS'])
        ->and($html)->toContain('Hoi, hier is de code voor je nieuwe adres.')
        ->toContain('Je wilt new@example.org gebruiken voor het beheer van Voorbeeldsite.')
        ->toContain($first)->toContain($second)
        ->toContain('Werkt 10 minuten, tot 14:12.')
        ->toContain('Vroeg jij dit niet aan?')
        ->toContain('Aangevraagd op 6 november om 14:02.')
        ->not->toContain('Sanne')
        ->not->toContain('current@example.org')
        ->not->toContain('href="https://www.example.org/made-cms')
        ->and($text)->toContain("Hoi, je code voor je nieuwe adres: {$first} {$second}")
        ->toContain('Werkt 10 minuten, tot 14:12.')
        ->not->toContain('Sanne')
        ->not->toContain('<');
});
