<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormSetupKey;
use Made\CmsPackage\Forms\Models\FormSubmission;

beforeEach(function (): void {
    config([
        'made-cms-package.forms.mail_to' => null,
        'mail.default' => 'smtp',
        'mail.mailers.smtp' => ['transport' => 'smtp'],
        'mail.from.address' => 'noreply@example.org',
    ]);
});

/**
 * Runs the check as a deploy does and gives what it ended with and what it wrote.
 *
 * @return array{int, string}
 */
function checkForms(): array
{
    $code = Artisan::call('made-cms:forms');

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

it('warns when the thank-you page of a form is gone', function (): void {
    $page = Page::factory()->create();
    checkedForm('contact', 'Contact', attributes: ['after_sending' => AfterSending::Page, 'thanks_link_id' => Link::factory()->toPage($page)->create()->id]);
    $page->delete();

    [$code, $output] = checkForms();

    expect($code)->toBe(0)
        ->and($output)->toContain('De bedankpagina is weg: bezoekers komen na het versturen op een pagina die niet bestaat.');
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
        ->and($output)->toContain('Verwijderd in het CMS, komt niet terug bij een uitrol: aanmelden-2025, oud-contact');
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

it('never mails without being asked', function (): void {
    Notification::fake();
    checkedForm('contact', 'Contact');

    $this->artisan('made-cms:forms')->assertSuccessful();

    Notification::assertNothingSent();
});
