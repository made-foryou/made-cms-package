<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Made\CmsPackage\Forms\Data\ConfirmationMail;
use Made\CmsPackage\Forms\Notifications\ConfirmationNotification;

beforeEach(function (): void {
    config([
        'mail.from' => ['address' => 'website@example.org', 'name' => 'Laravel'],
        'made-cms-package.mail.from_name' => 'Made CMS',
    ]);
});

function confirmationMail(?string $purpose = 'We gebruiken je gegevens om je vraag te beantwoorden.', ?string $replyTo = 'info@example.org'): ConfirmationNotification
{
    return new ConfirmationNotification(
        mail: new ConfirmationMail('Contact', $purpose, CarbonImmutable::parse('2027-03-09 16:05'), $replyTo),
        site: 'Tafeltennisclub Voorbeeld',
        host: 'example.org',
        siteUrl: 'https://example.org',
    );
}

function confirmationMailMessage(ConfirmationNotification $notification): MailMessage
{
    return $notification->toMail(new AnonymousNotifiable);
}

function confirmationMailHtml(ConfirmationNotification $notification): string
{
    return (string) confirmationMailMessage($notification)->render();
}

function confirmationMailText(ConfirmationNotification $notification): string
{
    $mail = confirmationMailMessage($notification);

    return view($mail->view['text'], $mail->data())->render();
}

it('comes from the site, and a reply goes to whoever the form mails to', function (): void {
    $mail = confirmationMailMessage(confirmationMail());

    expect($mail->subject)->toBe('We hebben je bericht ontvangen · Contact')
        ->and($mail->from)->toBe(['website@example.org', 'Tafeltennisclub Voorbeeld'])
        ->and($mail->replyTo)->toBe([['info@example.org', null]]);
});

it('leaves the sender to the mailer when the site has no address', function (?string $address): void {
    config(['mail.from.address' => $address]);

    expect(confirmationMailMessage(confirmationMail())->from)->toBe([]);
})->with(['none' => [null], 'empty' => ['']]);

it('says what was sent through which form and why, and nothing the visitor typed', function (): void {
    $html = confirmationMailHtml(confirmationMail());

    expect($html)->toContain('We hebben je bericht ontvangen')
        ->and($html)->toContain('Bedankt. Je stuurde ons op dinsdag 9 maart 2027 een bericht via het formulier Contact op example.org.')
        ->and($html)->toContain('Wat we met je gegevens doen')
        ->and($html)->toContain('We gebruiken je gegevens om je vraag te beantwoorden.')
        ->and($html)->toContain('Klopt er iets niet, of wil je iets aanvullen? Beantwoord dan deze mail.')
        ->and($html)->toContain('Je krijgt deze mail omdat je het formulier Contact invulde op example.org.')
        ->and($html)->toContain('href="https://example.org"');
});

it('wears no colours or name of Made CMS: the site styles it', function (): void {
    $html = confirmationMailHtml(confirmationMail());

    expect($html)->not->toContain('Made CMS')
        ->and($html)->not->toContain('MADE')
        ->and($html)->not->toContain('#be8a1c');
});

it('leaves out what it does not know', function (): void {
    $notification = confirmationMail(purpose: null, replyTo: null);
    $html = confirmationMailHtml($notification);

    expect(confirmationMailMessage($notification)->replyTo)->toBe([])
        ->and($html)->not->toContain('Wat we met je gegevens doen');
});

it('says the same as plain text', function (): void {
    $text = confirmationMailText(confirmationMail());

    expect($text)->toContain('We hebben je bericht ontvangen')
        ->and($text)->toContain('via het formulier Contact op example.org.')
        ->and($text)->toContain("Wat we met je gegevens doen\nWe gebruiken je gegevens om je vraag te beantwoorden.")
        ->and($text)->toContain('Beantwoord dan deze mail.');
});

it('speaks the language of the site', function (): void {
    app()->setLocale('en');

    expect(confirmationMailHtml(confirmationMail()))->toContain('On Tuesday 9 March 2027 you sent us a message through the form Contact on example.org.');
});
