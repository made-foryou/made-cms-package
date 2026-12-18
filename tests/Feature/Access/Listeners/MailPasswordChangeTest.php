<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Actions\RemovePassword;
use Made\CmsPackage\Access\Actions\SetPassword;
use Made\CmsPackage\Access\Data\NewPassword;
use Made\CmsPackage\Access\Data\PasswordRemoval;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\AccountChangedNotification;

const CHROME_ON_WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

beforeEach(function (): void {
    Notification::fake();
    config([
        'app.url' => 'https://www.ttvmerwestad.nl',
        'app.name' => 'TTV Merwestad',
        'mail.from' => ['address' => 'website@example.com', 'name' => 'TTV Merwestad'],
    ]);
    $this->travelTo(now()->setDate(2026, 11, 6)->setTime(14, 2));
});

function changePassword(Editor $editor, ?string $userAgent = CHROME_ON_WINDOWS): void
{
    SetPassword::run(new NewPassword($editor, 'een nieuwe lange zin', keepRemembered: false, userAgent: $userAgent));

    app(DeferredCallbackCollection::class)->invoke();
}

function accountChangedMail(): array
{
    $sent = null;

    Notification::assertSentOnDemand(AccountChangedNotification::class, function (AccountChangedNotification $notification) use (&$sent): bool {
        $sent = $notification;

        return true;
    });

    $mail = $sent->toMail(new AnonymousNotifiable);

    return [$mail, (string) $mail->render(), view($mail->view['text'], $mail->data())->render()];
}

it('mails the editor once the answer is sent that the password changed', function (): void {
    $editor = Editor::factory()->create(['email' => 'redacteur@example.org', 'name' => 'Sanne de Vries']);

    SetPassword::run(new NewPassword($editor, 'een nieuwe lange zin', keepRemembered: false, userAgent: null));

    Notification::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemand(
        AccountChangedNotification::class,
        fn (AccountChangedNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'redacteur@example.org'
            && $notification->change === AccountChange::PasswordChanged
            && $notification->firstName === 'Sanne'
            && $notification->url === 'https://www.ttvmerwestad.nl/made-cms/account'
            && $notification->locale === 'nl',
    );
});

it('renders the mail of the design: what, when and where, the account and what to do when it was not you', function (): void {
    changePassword(Editor::factory()->create(['name' => 'Sanne de Vries']));

    [$mail, $html, $text] = accountChangedMail();

    expect($mail->subject)->toBe('Je wachtwoord voor TTV Merwestad is gewijzigd')
        ->and($mail->from)->toBe(['website@example.com', 'Made CMS'])
        ->and($html)->toContain('Hoi Sanne, je wachtwoord is gewijzigd.')
        ->toContain('Andere apparaten zijn uitgelogd; dit apparaat blijft ingelogd.')
        ->toContain('Wachtwoord gewijzigd')
        ->toContain('6 november 2026, 14:02')
        ->toContain('Een Windows-pc (Chrome)')
        ->toContain('href="https://www.ttvmerwestad.nl/made-cms/account"')
        ->toContain('Was jij dit niet?')
        ->toContain('Gedaan op 6 november om 14:02 op een Windows-pc (Chrome).')
        ->not->toContain('een nieuwe lange zin')
        ->and($text)->toContain('Hoi Sanne, je wachtwoord voor TTV Merwestad is gewijzigd op 6 november om 14:02.')
        ->toContain('Was jij dit niet?')
        ->toContain('https://www.ttvmerwestad.nl/made-cms/account')
        ->not->toContain('<')
        ->not->toContain('een nieuwe lange zin');
});

it('tells a first password was set, and leaves out where when the browser is unknown', function (): void {
    changePassword(Editor::factory()->withoutPassword()->create(['name' => 'Sanne de Vries']), null);

    [$mail, $html] = accountChangedMail();

    expect($mail->subject)->toBe('Je wachtwoord voor TTV Merwestad is ingesteld')
        ->and($html)->toContain('Hoi Sanne, je wachtwoord is ingesteld.')
        ->toContain('Wachtwoord ingesteld')
        ->toContain('Gedaan op 6 november om 14:02.')
        ->not->toContain('Waar');
});

it('mails once that the password was removed, after the answer', function (): void {
    $editor = Editor::factory()->create(['email' => 'redacteur@example.org', 'name' => 'Sanne de Vries']);

    RemovePassword::run(new PasswordRemoval($editor, keepRemembered: false, userAgent: CHROME_ON_WINDOWS));

    Notification::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemandTimes(AccountChangedNotification::class, 1);

    [$mail, $html, $text] = accountChangedMail();

    expect($mail->subject)->toBe('Je wachtwoord voor TTV Merwestad is verwijderd')
        ->and($html)->toContain('Hoi Sanne, je wachtwoord is verwijderd.')
        ->toContain('Je logt voortaan in met een code die we je mailen. Andere apparaten zijn uitgelogd.')
        ->toContain('Wachtwoord verwijderd')
        ->toContain('6 november 2026, 14:02')
        ->toContain('Een Windows-pc (Chrome)')
        ->toContain('Was jij dit niet?')
        ->not->toContain('Tweestapsverificatie')
        ->and($text)->toContain('Hoi Sanne, je wachtwoord voor TTV Merwestad is verwijderd op 6 november om 14:02.')
        ->not->toContain('tweestapsverificatie');
});

it('says in the same mail that two factor went off with the password', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create(['name' => 'Sanne de Vries']);

    RemovePassword::run(new PasswordRemoval($editor, keepRemembered: false, userAgent: CHROME_ON_WINDOWS));
    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemandTimes(AccountChangedNotification::class, 1);

    [$mail, $html, $text] = accountChangedMail();

    expect($mail->subject)->toBe('Je wachtwoord voor TTV Merwestad is verwijderd')
        ->and($html)->toContain('Tweestapsverificatie is mee uitgezet; die hoort bij een wachtwoord.')
        ->toContain('Wachtwoord verwijderd, tweestapsverificatie uit')
        ->and($text)->toContain('Hoi Sanne, je wachtwoord voor TTV Merwestad is verwijderd op 6 november om 14:02, en tweestapsverificatie staat uit.');
});
