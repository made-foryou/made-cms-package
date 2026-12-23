<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormSetupKey;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Forms\Notifications\TestMailNotification;
use Made\CmsPackage\Tests\Fixtures\Mail\FailingTransport;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function (): void {
    config([
        'made-cms-package.forms.mail_to' => null,
        'mail.default' => 'smtp',
        'mail.mailers.smtp' => ['transport' => 'smtp'],
        'mail.from.address' => 'noreply@example.org',
    ]);
});

/**
 * Runs the check as a deploy does, with a test mail when asked, and gives what it ended with and what it wrote.
 *
 * @return array{int, string}
 */
function checkForms(bool $testMail = false): array
{
    $code = Artisan::call('made-cms:forms', $testMail ? ['--test-mail' => true] : []);

    return [$code, Artisan::output()];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function checkedForm(string $key, string $name, string $state = 'open', ?string $mailTo = 'info@example.org', array $attributes = []): Form
{
    $form = Form::factory()->withKey($key)->mailingTo($mailTo)->create(['name' => $name, 'state' => $state, ...$attributes]);
    FormField::factory()->for($form)->create();

    return $form;
}

it('says when the site has no forms yet', function (): void {
    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)->toContain('Er zijn nog geen formulieren.');
});

it('names every form with where it stands and who gets what it takes', function (): void {
    checkedForm('contact', 'Contact');
    checkedForm('proefles', 'Proefles aanvragen', 'draft', 'training@example.org');
    checkedForm('zaalhuur', 'Zaalhuur', 'closed');

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)
        ->toContain('contact · Contact')
        ->toContain('open, mailt naar info@example.org')
        ->toContain('proefles · Proefles aanvragen')
        ->toContain('concept, mailt naar training@example.org')
        ->toContain('Neemt nog niets aan: open het in het CMS.')
        ->toContain('zaalhuur · Zaalhuur')
        ->toContain('gesloten, mailt naar info@example.org')
        ->toContain('Mail van de site')
        ->toContain('smtp, van noreply@example.org')
        ->toContain('Elk open formulier kan inzendingen ontvangen.');
});

it('mails to the default address of the site when a form has none of its own', function (): void {
    config(['made-cms-package.forms.mail_to' => 'info@example.org']);
    checkedForm('contact', 'Contact', mailTo: null);

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)->toContain('open, mailt naar info@example.org');
});

it('fails when an open form cannot take anything, and says what it needs', function (): void {
    checkedForm('contact', 'Contact', mailTo: null);

    [$code, $output] = checkForms();

    expect($code)->toBe(1)
        ->and($output)
        ->toContain('open, zonder adres')
        ->toContain('Heeft geen adres: geef het formulier een adres of stel MADE_CMS_FORMS_MAIL_TO in.')
        ->toContain('Een open formulier kan geen inzendingen ontvangen.');
});

it('says what a draft still needs to open, without failing', function (): void {
    Form::factory()->withKey('nieuwsbrief')->create(['name' => 'Nieuwsbrief']);

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)
        ->toContain('Heeft geen velden.')
        ->toContain('Heeft geen adres: geef het formulier een adres of stel MADE_CMS_FORMS_MAIL_TO in.');
});

it('fails when an open form counts on a default address that is no address', function (): void {
    config(['made-cms-package.forms.mail_to' => 'info@']);
    checkedForm('contact', 'Contact', mailTo: null);

    [$code, $output] = checkForms();

    expect($code)->toBe(1)
        ->and($output)
        ->toContain('Heeft geen adres')
        ->toContain('MADE_CMS_FORMS_MAIL_TO is geen e-mailadres (info@): een formulier zonder eigen adres mailt nergens naartoe.');
});

it('only warns about the default address while every open form has its own', function (): void {
    config(['made-cms-package.forms.mail_to' => 'info@']);
    checkedForm('contact', 'Contact');

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)->toContain('MADE_CMS_FORMS_MAIL_TO is geen e-mailadres (info@)');
});

it('warns when what a visitor goes to after sending does not work', function (): void {
    checkedForm('contact', 'Contact', attributes: ['after_sending' => AfterSending::Page, 'thanks_link_id' => Link::factory()->checked(LinkCheckStatus::Broken)->create()->id]);

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)
        ->toContain('De bedankpagina werkt niet: bezoekers komen na het versturen niet waar ze moeten zijn.')
        ->not->toContain('weg');
});

it('warns when the thank-you page of a form is gone', function (): void {
    $page = Page::factory()->create();
    checkedForm('contact', 'Contact', attributes: ['after_sending' => AfterSending::Page, 'thanks_link_id' => Link::factory()->toPage($page)->create()->id]);
    $page->delete();

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)->toContain('De bedankpagina is weg: bezoekers lezen na het versturen de bedanktekst bij het formulier.');
});

it('warns when the thank-you page of a form is not published yet', function (): void {
    $page = Page::factory()->create();
    checkedForm('contact', 'Contact', attributes: ['after_sending' => AfterSending::Page, 'thanks_link_id' => Link::factory()->toPage($page)->create()->id]);

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)->toContain('De bedankpagina is nog niet gepubliceerd: tot dan lezen bezoekers na het versturen de bedanktekst bij het formulier.');
});

it('says nothing of a thank-you page that is published', function (): void {
    $page = Page::factory()->published()->create();
    checkedForm('contact', 'Contact', attributes: ['after_sending' => AfterSending::Page, 'thanks_link_id' => Link::factory()->toPage($page)->create()->id]);

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)->not->toContain('bedankpagina');
});

it('says which submissions wait for their mail and why', function (): void {
    $form = checkedForm('contact', 'Contact');
    FormSubmission::factory()->for($form)->failed(MailFailure::NoConnection)->count(2)->create();

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)
        ->toContain('2 inzendingen wachten op hun mail')
        ->toContain('De mailserver was niet te bereiken.');
});

it('names the forms an editor removed, which a deploy does not bring back', function (): void {
    checkedForm('contact', 'Contact');
    FormSetupKey::factory()->withKey('oud-contact')->create();
    FormSetupKey::factory()->withKey('aanmelden-2025')->create();

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)->toContain('Verwijderd in het CMS, komt niet terug bij een uitrol: aanmelden-2025, oud-contact')
        ->and($output)->not->toMatch('/\n[ \t]*\n[ \t]*\n/');
});

it('fails when the mail of the site never leaves it while a form is open', function (string $transport): void {
    config(['mail.default' => $transport, "mail.mailers.{$transport}" => ['transport' => $transport]]);
    checkedForm('contact', 'Contact');

    [$code, $output] = checkForms();

    expect($code)->toBe(1)
        ->and($output)
        ->toContain("De mail gaat niet de deur uit: de mailer is {$transport}. Stel MAIL_MAILER in.")
        ->toContain('Een open formulier kan geen inzendingen ontvangen.');
})->with(['log', 'array']);

it('only warns about the mail of the site while no form is open', function (): void {
    config(['mail.default' => 'log', 'mail.mailers.log' => ['transport' => 'log']]);
    checkedForm('contact', 'Contact', 'draft');

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)->toContain('De mail gaat niet de deur uit: de mailer is log. Stel MAIL_MAILER in.');
});

it('fails when the site has no address to send from while a form is open', function (): void {
    config(['mail.from.address' => null]);
    checkedForm('contact', 'Contact');

    [$code, $output] = checkForms();

    expect($code)->toBe(1)
        ->and($output)->toContain('Er is geen afzender: stel MAIL_FROM_ADDRESS in, anders mislukt elke mail.');
});

it('fails when the mailer of the site is not set up while a form is open', function (): void {
    config(['mail.default' => 'weg']);
    checkedForm('contact', 'Contact');

    [$code, $output] = checkForms();

    expect($code)->toBe(1)
        ->and($output)->toContain('De mailer weg is niet ingesteld. Stel MAIL_MAILER in.');
});

it('fails when a failover falls back on a mailer that keeps the mail, or on one that is not set up', function (?array $second, string $problem): void {
    config([
        'mail.default' => 'failover',
        'mail.mailers.failover' => ['transport' => 'failover', 'mailers' => ['smtp', 'tweede']],
        'mail.mailers.tweede' => $second,
    ]);
    checkedForm('contact', 'Contact');

    [$code, $output] = checkForms();

    expect($code)->toBe(1)
        ->and($output)
        ->toContain('failover (smtp, tweede), van noreply@example.org')
        ->toContain($problem)
        ->toContain('Een open formulier kan geen inzendingen ontvangen.');
})->with([
    'the log' => [['transport' => 'log'], 'De mailer failover kan een mail aan tweede geven, en die verstuurt niets (log): de inzending is dan weg. Haal tweede uit de mailers van failover.'],
    'not set up' => [null, 'De mailer tweede in failover is niet ingesteld. Stel hem in, of haal hem uit de mailers van failover.'],
]);

it('fails when a failover has no mailers while a form is open', function (): void {
    config(['mail.default' => 'failover', 'mail.mailers.failover' => ['transport' => 'failover', 'mailers' => []]]);
    checkedForm('contact', 'Contact');

    [$code, $output] = checkForms();

    expect($code)->toBe(1)
        ->and($output)->toContain('De mailer failover is niet ingesteld. Stel MAIL_MAILER in.');
});

it('passes for a failover between mailers that both hand the mail on', function (): void {
    config([
        'mail.default' => 'failover',
        'mail.mailers.failover' => ['transport' => 'failover', 'mailers' => ['smtp', 'ses']],
        'mail.mailers.ses' => ['transport' => 'ses'],
    ]);
    checkedForm('contact', 'Contact');

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)->toContain('failover (smtp, ses), van noreply@example.org');
});

it('passes for a mailer that is set up with a url and a sender of its own', function (): void {
    config([
        'mail.from.address' => null,
        'mail.mailers.smtp' => ['url' => 'smtp://user:geheim@mail.example.org:587', 'from' => ['address' => 'mailer@example.org']],
    ]);
    checkedForm('contact', 'Contact');

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)->toContain('smtp, van mailer@example.org')
        ->not->toContain('geheim');
});

it('never mails without being asked', function (): void {
    Notification::fake();
    checkedForm('contact', 'Contact');

    $this->artisan('made-cms:forms')->assertSuccessful();

    Notification::assertNothingSent();
});

it('mails a test to every address an open form mails to when asked', function (): void {
    Notification::fake();
    checkedForm('contact', 'Contact');
    checkedForm('zaalhuur', 'Zaalhuur');
    checkedForm('proefles', 'Proefles', mailTo: 'training@example.org');
    checkedForm('nieuwsbrief', 'Nieuwsbrief', 'draft', 'nieuws@example.org');

    [$code, $output] = checkForms(testMail: true);

    expect($code)->toBe(0)
        ->and($output)
        ->toContain('Proefmail naar info@example.org')
        ->toContain('Voor Contact, Zaalhuur')
        ->toContain('Proefmail naar training@example.org')
        ->not->toContain('Proefmail naar nieuws@example.org')
        ->toContain('verstuurd');
    Notification::assertSentOnDemandTimes(TestMailNotification::class, 2);
});

it('fails when a test mail does not get out, and says why without the message of the mail server', function (): void {
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Failed to authenticate on SMTP server with username "geheim"', 535)));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    checkedForm('contact', 'Contact');

    [$code, $output] = checkForms(testMail: true);

    expect($code)->toBe(1)
        ->and($output)
        ->toContain('mislukt')
        ->toContain('De mailserver was niet te bereiken. Fout: '.TransportException::class.', code 535.')
        ->toContain('Een proefmail ging niet de deur uit.')
        ->not->toContain('geheim');
});

it('says which addresses got no test mail once the mail server is out of reach', function (): void {
    Mail::extend('failing', fn (): FailingTransport => new FailingTransport(new TransportException('Connection refused')));
    config(['mail.mailers.failing' => ['transport' => 'failing'], 'mail.default' => 'failing']);
    checkedForm('contact', 'Contact');
    checkedForm('proefles', 'Proefles', mailTo: 'training@example.org');

    [$code, $output] = checkForms(testMail: true);

    expect($code)->toBe(1)
        ->and($output)
        ->toMatch('/Proefmail naar info@example\.org \.+ mislukt/')
        ->toMatch('/Proefmail naar training@example\.org \.+ niet geprobeerd/')
        ->toContain('Voor Proefles');
});

it('says a test mail stayed in a mailer that keeps it', function (): void {
    config(['mail.default' => 'array', 'mail.mailers.array' => ['transport' => 'array']]);
    checkedForm('contact', 'Contact');

    [$code, $output] = checkForms(testMail: true);

    expect($code)->toBe(1)
        ->and($output)->toContain('bleef in de mailer array');
});

it('never says a test mail was sent when a failover may have kept it', function (): void {
    config([
        'mail.default' => 'failover',
        'mail.mailers.failover' => ['transport' => 'failover', 'mailers' => ['array', 'log']],
        'mail.mailers.array' => ['transport' => 'array'],
        'mail.mailers.log' => ['transport' => 'log'],
    ]);
    checkedForm('contact', 'Contact');

    [$code, $output] = checkForms(testMail: true);

    expect($code)->toBe(1)
        ->and($output)->toContain('verstuurd of gebleven in array, log');
});

it('says no test mail went out when no open form mails to an address', function (): void {
    Notification::fake();
    checkedForm('nieuwsbrief', 'Nieuwsbrief', 'draft');

    [$code, $output] = checkForms(testMail: true);

    expect($code)->toBe(0)
        ->and($output)->toContain('Geen open formulier mailt naar een adres: er ging geen proefmail uit.');
    Notification::assertNothingSent();
});
