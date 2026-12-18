<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Actions\ConfirmEmailChange;
use Made\CmsPackage\Access\Data\EmailChangeConfirmation;
use Made\CmsPackage\Access\Events\EditorEmailChanged;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Access\Notifications\EmailChangedNotification;
use Made\CmsPackage\Database\Factories\Access\EmailChangeFactory;

const FIREFOX_ON_LINUX = 'Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0';

beforeEach(function (): void {
    Notification::fake();
    config([
        'app.url' => 'https://www.example.org',
        'app.name' => 'Voorbeeldsite',
        'mail.from' => ['address' => 'website@example.org', 'name' => 'Voorbeeldsite'],
    ]);
    $this->travelTo(now()->setDate(2026, 11, 6)->setTime(14, 2));
    $this->editor = Editor::factory()->create(['email' => 'old@example.org', 'name' => 'Sanne de Vries']);
    EmailChange::factory()->for($this->editor)->create(['email' => 'new@example.org', 'previous_email' => 'old@example.org']);
});

/**
 * Changes the address with the code and returns the token of the link the old address got.
 */
function changeAddress(Editor $editor, ?string $userAgent = FIREFOX_ON_LINUX): string
{
    $token = '';
    Event::listen(EditorEmailChanged::class, function (EditorEmailChanged $event) use (&$token): void {
        $token = $event->undoToken;
    });

    ConfirmEmailChange::run(new EmailChangeConfirmation($editor, EmailChangeFactory::CODE, EmailChangeFactory::BINDING, $userAgent));

    app(DeferredCallbackCollection::class)->invoke();

    return $token;
}

function emailChangedMail(): array
{
    $sent = null;

    Notification::assertSentOnDemand(EmailChangedNotification::class, function (EmailChangedNotification $notification) use (&$sent): bool {
        $sent = $notification;

        return true;
    });

    $mail = $sent->toMail(new AnonymousNotifiable);

    return [$mail, (string) $mail->render(), view($mail->view['text'], $mail->data())->render()];
}

it('mails the old address once the answer is sent, and nothing to the new one', function (): void {
    ConfirmEmailChange::run(new EmailChangeConfirmation($this->editor, EmailChangeFactory::CODE, EmailChangeFactory::BINDING, null));

    Notification::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemandTimes(EmailChangedNotification::class, 1);
    Notification::assertSentOnDemand(
        EmailChangedNotification::class,
        fn (EmailChangedNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'old@example.org'
            && $notification->previousEmail === 'old@example.org'
            && $notification->email === 'new@example.org'
            && $notification->firstName === 'Sanne'
            && $notification->locale === 'nl',
    );
});

it('renders the mail of the design: old and new, when and where, and the button that undoes it', function (): void {
    $token = changeAddress($this->editor);
    $link = 'https://www.example.org/made-cms/email/undo/'.$token;

    [$mail, $html, $text] = emailChangedMail();

    expect($mail->subject)->toBe('Je e-mailadres voor Voorbeeldsite is gewijzigd')
        ->and($mail->from)->toBe(['website@example.org', 'Made CMS'])
        ->and($html)->toContain('Je logt voortaan in met new@example.org. Was jij dit niet? Zet het terug met de knop.')
        ->toContain('Hoi Sanne, je e-mailadres is gewijzigd.')
        ->toContain('Dit is de laatste mail op dit adres. Voortaan log je in met new@example.org; daar komen ook je inlogcodes en mails over je account.')
        ->toContain('old@example.org')
        ->toContain('6 november 2026, 14:02')
        ->toContain('Een Linux-computer (Firefox)')
        ->toContain('Dit was ik niet')
        ->toContain('href="'.$link.'"')
        ->toContain('Werkt 24 uur, tot 7 november om 14:02, en één keer.')
        ->toContain('Was jij dit wel?')
        ->toContain('Gedaan op 6 november om 14:02 op een Linux-computer (Firefox).')
        ->not->toContain(EmailChangeFactory::CODE)
        ->and($text)->toContain('Hoi Sanne, het e-mailadres van je account voor Voorbeeldsite is op 6 november om 14:02 gewijzigd van old@example.org naar new@example.org.')
        ->toContain('Was jij dit niet? Zet het terug met deze link; hij werkt 24 uur, tot 7 november om 14:02, en één keer:')
        ->toContain($link)
        ->not->toContain('<');
});

it('leaves out where when the browser is unknown', function (): void {
    changeAddress($this->editor, null);

    [, $html] = emailChangedMail();

    expect($html)->toContain('Gedaan op 6 november om 14:02.')
        ->not->toContain('>Waar<');
});

it('writes the mail in English for an English CMS', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);

    changeAddress($this->editor);

    app()->setLocale('en');
    [$mail, $html] = emailChangedMail();

    expect($mail->subject)->toBe('Your e-mail address for Voorbeeldsite changed')
        ->and($html)->toContain('This wasn&#039;t me')
        ->toContain('Works for 24 hours, until 7 November at 14:02, and once.');
});
