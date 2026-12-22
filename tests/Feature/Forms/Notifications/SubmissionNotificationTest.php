<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Made\CmsPackage\Forms\Data\AnsweredField;
use Made\CmsPackage\Forms\Data\Sender;
use Made\CmsPackage\Forms\Data\SubmissionMail;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Notifications\SubmissionNotification;

beforeEach(function (): void {
    config([
        'app.name' => 'Tafeltennisclub Voorbeeld',
        'app.url' => 'https://example.org',
        'mail.from' => ['address' => 'website@example.org', 'name' => 'Tafeltennisclub Voorbeeld'],
        'made-cms-package.mail.from_name' => 'Made CMS',
    ]);
});

/**
 * The mail of a submission to the contact form, by R. Bakker from the page /contact.
 *
 * @param  list<AnsweredField>|null  $fields
 */
function submissionMail(?array $fields = null, ?Sender $sender = null, ?string $pageUrl = 'https://example.org/contact'): SubmissionNotification
{
    return new SubmissionNotification(
        mail: new SubmissionMail(
            formName: 'Contact',
            fields: $fields ?? [
                new AnsweredField('Naam', FieldKind::ShortText, ['content' => 'name'], 'R. Bakker'),
                new AnsweredField('E-mailadres', FieldKind::Email, [], 'r.bakker@example.com'),
                new AnsweredField('Bericht', FieldKind::LongText, [], "Is de zaal op zaterdag te huur?\nGraag hoor ik wat het kost."),
                new AnsweredField('Aantal', FieldKind::Number, ['unit' => 'personen'], 20),
                new AnsweredField('Telefoon', FieldKind::Phone, [], null),
                new AnsweredField('Nieuwsbrief', FieldKind::Checkbox, [], null),
            ],
            sender: $sender ?? new Sender('R. Bakker', 'r.bakker@example.com'),
            receivedAt: CarbonImmutable::parse('2027-03-09 16:05'),
            pageUrl: $pageUrl,
        ),
        site: 'Tafeltennisclub Voorbeeld',
        host: 'example.org',
    );
}

function submissionMailMessage(SubmissionNotification $notification): MailMessage
{
    return $notification->toMail(new AnonymousNotifiable);
}

function submissionMailHtml(SubmissionNotification $notification): string
{
    return (string) submissionMailMessage($notification)->render();
}

function submissionMailText(SubmissionNotification $notification): string
{
    $mail = submissionMailMessage($notification);

    return view($mail->view['text'], $mail->data())->render();
}

it('comes from the CMS, names the form and the sender, and a reply goes to the sender', function (): void {
    $mail = submissionMailMessage(submissionMail());

    expect($mail->subject)->toBe('Contact: R. Bakker')
        ->and($mail->from)->toBe(['website@example.org', 'Made CMS'])
        ->and($mail->replyTo)->toBe([['r.bakker@example.com', 'R. Bakker']]);
});

it('shows every answered field with its label, in the order of the form, and a long text in a box of its own', function (): void {
    $html = submissionMailHtml(submissionMail());

    expect($html)->toContain('R. Bakker vulde Contact in')
        ->and($html)->toContain('Nieuwe inzending via de site')
        ->and($html)->toContain('20 personen')
        ->and($html)->toContain('Nee')
        ->and($html)->toContain('Is de zaal op zaterdag te huur?<br />')
        ->and($html)->toContain('dinsdag 9 maart 2027 om 16:05')
        ->and($html)->toContain('href="https://example.org/contact"')
        ->and($html)->toContain('href="mailto:r.bakker@example.com"')
        ->and($html)->toContain('Beantwoord R. Bakker')
        ->and($html)->toContain('Dit formulier bewaart niets in Made CMS.')
        ->and($html)->toContain('Je krijgt deze mail omdat het formulier Contact op example.org naar dit adres mailt.')
        ->and($html)->not->toContain('Telefoon')
        ->and(strpos($html, 'E-mailadres'))->toBeLessThan(strpos($html, 'Aantal'))
        ->and(strpos($html, 'Aantal'))->toBeLessThan(strpos($html, 'Nieuwsbrief'));
});

it('starts the preview in the inbox with the long text', function (): void {
    expect(submissionMailHtml(submissionMail()))->toContain('mso-hide: all;">Is de zaal op zaterdag te huur? Graag hoor ik wat het kost.</div>');
});

it('says someone sent it, and offers no reply, when the visitor gave no name and no address', function (): void {
    $notification = submissionMail(
        fields: [new AnsweredField('Vraag', FieldKind::ShortText, [], 'Hoe laat begint de training?')],
        sender: new Sender(null, null),
        pageUrl: null,
    );
    $mail = submissionMailMessage($notification);
    $html = submissionMailHtml($notification);

    expect($mail->subject)->toBe('Contact: nieuwe inzending')
        ->and($mail->replyTo)->toBe([])
        ->and($html)->toContain('Iemand vulde Contact in')
        ->and($html)->toContain('mso-hide: all;">Iemand vulde Contact in</div>')
        ->and($html)->not->toContain('Beantwoord')
        ->and($html)->not->toContain('Pagina');
});

it('offers a reply to the address when the visitor gave no name', function (): void {
    $html = submissionMailHtml(submissionMail(sender: new Sender(null, 'r.bakker@example.com')));

    expect($html)->toContain('Beantwoord r.bakker@example.com')
        ->and($html)->toContain('rechtstreeks naar r.bakker@example.com');
});

it('escapes what the visitor typed', function (): void {
    $html = submissionMailHtml(submissionMail(
        fields: [new AnsweredField('Bericht', FieldKind::LongText, [], '<a href="https://example.com">Klik</a>')],
        sender: new Sender('<b>R. Bakker</b>', null),
    ));

    expect($html)->not->toContain('<a href="https://example.com">')
        ->and($html)->not->toContain('<b>R. Bakker</b>')
        ->and($html)->toContain('&lt;a href=&quot;https://example.com&quot;&gt;Klik&lt;/a&gt;');
});

it('links an address only to that address, also when it holds the parts of a link', function (): void {
    $html = submissionMailHtml(submissionMail(
        fields: [new AnsweredField('E-mailadres', FieldKind::Email, [], 'r.bakker?bcc=iemand@example.com')],
        sender: new Sender(null, 'r.bakker?bcc=iemand@example.com'),
    ));

    expect(substr_count($html, 'href="mailto:r.bakker%3Fbcc%3Diemand@example.com"'))->toBe(2)
        ->and($html)->not->toContain('mailto:r.bakker?bcc');
});

it('says the same as plain text', function (): void {
    $text = submissionMailText(submissionMail());

    expect($text)->toContain('R. Bakker vulde Contact in')
        ->and($text)->toContain("Naam: R. Bakker\nE-mailadres: r.bakker@example.com\nAantal: 20 personen\nNieuwsbrief: Nee")
        ->and($text)->toContain("Bericht:\nIs de zaal op zaterdag te huur?\nGraag hoor ik wat het kost.")
        ->and($text)->toContain('Ontvangen: dinsdag 9 maart 2027 om 16:05')
        ->and($text)->toContain('Pagina: https://example.org/contact')
        ->and($text)->toContain('Dit formulier bewaart niets in Made CMS.')
        ->and($text)->not->toContain('&');
});

it('speaks the language it is sent in', function (): void {
    app()->setLocale('en');

    $html = submissionMailHtml(submissionMail());

    expect($html)->toContain('R. Bakker filled in Contact')
        ->and($html)->toContain('Tuesday 9 March 2027 at 16:05');
});
