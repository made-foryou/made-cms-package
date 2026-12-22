<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Made\CmsPackage\Forms\Notifications\TestMailNotification;

beforeEach(function (): void {
    config([
        'app.name' => 'Tafeltennisclub Voorbeeld',
        'app.url' => 'https://example.org',
        'mail.from' => ['address' => 'website@example.org', 'name' => 'Tafeltennisclub Voorbeeld'],
        'made-cms-package.mail.from_name' => 'Made CMS',
    ]);
});

/**
 * @param  list<string>  $forms
 */
function testMail(array $forms = ['Contact', 'Zaalhuur']): TestMailNotification
{
    return new TestMailNotification($forms, 'Tafeltennisclub Voorbeeld', 'example.org');
}

it('comes from the CMS, the way the mail of a submission does', function (): void {
    $mail = testMail()->toMail(new AnonymousNotifiable);

    expect($mail->from)->toBe(['website@example.org', 'Made CMS'])
        ->and($mail->subject)->toBe('Proefmail: de formulieren van example.org komen hier aan');
});

it('names the forms that mail to the address, and what to do with it', function (): void {
    $html = (string) testMail()->toMail(new AnonymousNotifiable)->render();

    expect($html)->toContain('De formulieren van example.org komen hier aan')
        ->and($html)->toContain('komt een inzending van deze formulieren ook bij dit adres aan')
        ->and($html)->toContain('>Contact</td>')
        ->and($html)->toContain('>Zaalhuur</td>')
        ->and($html)->toContain('Markeer hem dan als geen spam')
        ->and($html)->toContain('Je krijgt deze mail omdat een formulier op example.org naar dit adres mailt.')
        ->and($html)->toContain('mso-hide: all;">Komt deze mail aan, dan komen de inzendingen ook aan.</div>');
});

it('speaks of one form when one form mails to the address', function (): void {
    $html = (string) testMail(['Contact'])->toMail(new AnonymousNotifiable)->render();

    expect($html)->toContain('komt een inzending van dit formulier ook bij dit adres aan');
});

it('escapes the name of a form in the html, and keeps it in the plain text', function (): void {
    $mail = testMail(['<b>Contact</b> & meer'])->toMail(new AnonymousNotifiable);
    $text = (string) view($mail->view['text'], $mail->viewData);

    expect((string) $mail->render())->toContain('&lt;b&gt;Contact&lt;/b&gt; &amp; meer')->not->toContain('<b>Contact</b>')
        ->and($text)->toContain('- <b>Contact</b> & meer')
        ->and($text)->not->toContain('<table');
});
