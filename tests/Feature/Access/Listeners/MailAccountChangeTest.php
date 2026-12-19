<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Notification;
use Made\CmsPackage\Access\Actions\ConfirmTwoFactor;
use Made\CmsPackage\Access\Actions\RegenerateRecoveryCodes;
use Made\CmsPackage\Access\Actions\RemovePasskey;
use Made\CmsPackage\Access\Actions\RemovePassword;
use Made\CmsPackage\Access\Actions\SetPassword;
use Made\CmsPackage\Access\Actions\TurnOffTwoFactor;
use Made\CmsPackage\Access\Actions\UndoEmailChange;
use Made\CmsPackage\Access\Actions\UseRecoveryCode;
use Made\CmsPackage\Access\Data\EmailChangeUndo;
use Made\CmsPackage\Access\Data\NewPassword;
use Made\CmsPackage\Access\Data\PasskeyRemoval;
use Made\CmsPackage\Access\Data\PasswordRemoval;
use Made\CmsPackage\Access\Data\RecoveryCodesRequest;
use Made\CmsPackage\Access\Data\RecoveryCodeUse;
use Made\CmsPackage\Access\Data\TwoFactorConfirmation;
use Made\CmsPackage\Access\Data\TwoFactorShutdown;
use Made\CmsPackage\Access\Enums\AccountChange;
use Made\CmsPackage\Access\Events\PasskeyAdded;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Access\Models\Passkey;
use Made\CmsPackage\Access\Notifications\AccountChangedNotification;
use Made\CmsPackage\Database\Factories\Access\EditorFactory;
use Made\CmsPackage\Database\Factories\Access\EmailChangeFactory;
use PragmaRX\Google2FA\Google2FA;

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

it('mails that two factor went on, with how many recovery codes there are and never the secret or a code', function (): void {
    config(['made-cms-package.two_factor.recovery_codes' => 8]);
    $editor = Editor::factory()->create(['name' => 'Sanne de Vries']);
    $secret = 'KRUGS4ZANFZSAYJAONSWG4TFOQQGC3TE';

    $codes = ConfirmTwoFactor::run(new TwoFactorConfirmation($editor, $secret, (new Google2FA)->getCurrentOtp($secret), CHROME_ON_WINDOWS));

    Notification::assertNothingSent();
    app(DeferredCallbackCollection::class)->invoke();

    [$mail, $html, $text] = accountChangedMail();

    expect($mail->subject)->toBe('Tweestapsverificatie voor TTV Merwestad staat aan')
        ->and($html)->toContain('Hoi Sanne, tweestapsverificatie staat aan.')
        ->toContain('Log je in met je wachtwoord, dan vragen we voortaan ook een code uit je app.')
        ->toContain('Je hebt 8 herstelcodes gekregen')
        ->toContain('Tweestapsverificatie aangezet, 8 herstelcodes')
        ->toContain('Een Windows-pc (Chrome)')
        ->toContain('Was jij dit niet?')
        ->not->toContain($secret)
        ->not->toContain($codes->codes[0])
        ->and($text)->toContain('Hoi Sanne, tweestapsverificatie voor TTV Merwestad staat aan sinds 6 november om 14:02.')
        ->not->toContain($codes->codes[0]);
});

it('mails that two factor went off', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create(['name' => 'Sanne de Vries']);

    TurnOffTwoFactor::run(new TwoFactorShutdown($editor, CHROME_ON_WINDOWS));
    app(DeferredCallbackCollection::class)->invoke();

    [$mail, $html, $text] = accountChangedMail();

    expect($mail->subject)->toBe('Tweestapsverificatie voor TTV Merwestad staat uit')
        ->and($html)->toContain('Hoi Sanne, tweestapsverificatie staat uit.')
        ->toContain('Je oude herstelcodes werken niet meer.')
        ->toContain('Tweestapsverificatie uitgezet')
        ->and($text)->toContain('Hoi Sanne, tweestapsverificatie voor TTV Merwestad staat uit sinds 6 november om 14:02.');
});

it('mails that there are new recovery codes, without the codes', function (): void {
    config(['made-cms-package.two_factor.recovery_codes' => 8]);
    $editor = Editor::factory()->withTwoFactor()->create(['name' => 'Sanne de Vries']);

    $codes = RegenerateRecoveryCodes::run(new RecoveryCodesRequest($editor, CHROME_ON_WINDOWS));
    app(DeferredCallbackCollection::class)->invoke();

    [$mail, $html, $text] = accountChangedMail();

    expect($mail->subject)->toBe('Nieuwe herstelcodes voor TTV Merwestad')
        ->and($html)->toContain('Hoi Sanne, je hebt nieuwe herstelcodes.')
        ->toContain('Er zijn 8 nieuwe herstelcodes gemaakt. De oude werken niet meer.')
        ->toContain('Nieuwe herstelcodes (8)')
        ->not->toContain($codes->codes[0])
        ->and($text)->toContain('Hoi Sanne, er zijn 8 nieuwe herstelcodes gemaakt voor TTV Merwestad op 6 november om 14:02.')
        ->not->toContain($codes->codes[0]);
});

it('mails that a recovery code was used and how many are left', function (int $left, string $what): void {
    $codes = array_map(fn (int $i): string => 'herstel-code-'.$i, range(0, $left));
    $editor = Editor::factory()->withTwoFactor()->create([
        'name' => 'Sanne de Vries',
        'two_factor_recovery_codes' => array_map(fn (string $code): string => hash('sha256', $code), $codes),
    ]);

    UseRecoveryCode::run(new RecoveryCodeUse($editor, $codes[0], CHROME_ON_WINDOWS));
    app(DeferredCallbackCollection::class)->invoke();

    [$mail, $html, $text] = accountChangedMail();

    expect($mail->subject)->toBe('Er is een herstelcode gebruikt voor TTV Merwestad')
        ->and($html)->toContain('Hoi Sanne, er is een herstelcode gebruikt.')
        ->toContain($what)
        ->not->toContain($codes[0])
        ->and($text)->toContain('er is een herstelcode gebruikt voor TTV Merwestad op 6 november om 14:02.')
        ->not->toContain($codes[0]);
})->with([
    'several left' => [5, 'Herstelcode gebruikt, nog 5 over'],
    'one left' => [1, 'Herstelcode gebruikt, nog 1 over'],
    'none left' => [0, 'Herstelcode gebruikt, geen meer over'],
]);

it('sends nothing for a recovery code that did not work', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create();

    UseRecoveryCode::run(new RecoveryCodeUse($editor, 'herstel-code-drie', CHROME_ON_WINDOWS));
    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertNothingSent();
});

it('writes every mail in English for an English CMS', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);
    $editor = Editor::factory()->withTwoFactor()->create(['name' => 'Sanne de Vries']);

    UseRecoveryCode::run(new RecoveryCodeUse($editor, EditorFactory::RECOVERY_CODES[0], null));
    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemand(AccountChangedNotification::class, fn (AccountChangedNotification $notification): bool => $notification->locale === 'en');

    // Sending renders in the locale of the notification; rendering it here does the same.
    app()->setLocale('en');
    [$mail, $html] = accountChangedMail();

    expect($mail->subject)->toBe('A recovery code was used for TTV Merwestad')
        ->and($html)->toContain('Recovery code used, 1 left');
});

it('mails the address that is back that the account was undone, with what to do when they do not know who changed it', function (): void {
    $editor = Editor::factory()->withTwoFactor()->create(['email' => 'new@example.org', 'name' => 'Sanne de Vries']);
    EmailChange::factory()->for($editor)->confirmed()->create(['email' => 'new@example.org', 'previous_email' => 'old@example.org']);

    UndoEmailChange::run(new EmailChangeUndo(EmailChangeFactory::UNDO_TOKEN, CHROME_ON_WINDOWS));

    Notification::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemandTimes(AccountChangedNotification::class, 1);
    Notification::assertSentOnDemand(
        AccountChangedNotification::class,
        fn (AccountChangedNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'old@example.org'
            && $notification->change === AccountChange::EmailChangeUndone,
    );

    [$mail, $html, $text] = accountChangedMail();

    expect($mail->subject)->toBe('Je account voor TTV Merwestad is teruggezet')
        ->and($html)->toContain('Hoi Sanne, je account is teruggezet.')
        ->toContain('Je logt weer in met dit adres.')
        ->toContain('E-mailadres teruggezet, wachtwoord, tweestapsverificatie en passkeys weg')
        ->toContain('Een Windows-pc (Chrome)')
        ->toContain('Weet je niet wie je adres wijzigde?')
        ->toContain('Vertel het de beheerder van je site.')
        ->not->toContain('Was jij dit niet?')
        ->not->toContain('new@example.org')
        ->and($text)->toContain('Hoi Sanne, je account voor TTV Merwestad is teruggezet op 6 november om 14:02.')
        ->toContain('Weet je niet wie je adres wijzigde? Vertel het de beheerder van je site.');
});

it('says per change what to do when it was not you', function (AccountChange $change, string $html, string $text): void {
    $notification = new AccountChangedNotification($change, 'TTV Merwestad', 'https://www.ttvmerwestad.nl/made-cms/account', now()->toImmutable(), 'Sanne', null, 8);
    $mail = $notification->toMail(new AnonymousNotifiable);

    expect((string) $mail->render())->toContain('Was jij dit niet?')->toContain($html)
        ->and(view($mail->view['text'], $mail->data())->render())->toContain($text);
})->with([
    'a new password' => [AccountChange::PasswordChanged, 'Log in met een code in je mail en stel een nieuw wachtwoord in; dan wordt elk ander apparaat uitgelogd.', 'Was jij dit niet? Log in met een code in je mail en stel een nieuw wachtwoord in;'],
    'two factor on' => [AccountChange::TwoFactorEnabled, 'Log in met een code in je mail, zet tweestapsverificatie uit en stel een nieuw wachtwoord in;', 'Was jij dit niet? Log in met een code in je mail, zet tweestapsverificatie uit en stel een nieuw wachtwoord in;'],
    'new recovery codes' => [AccountChange::RecoveryCodesRegenerated, 'Log in met een code in je mail, stel een nieuw wachtwoord in en maak nieuwe herstelcodes;', 'Was jij dit niet? Log in met een code in je mail, stel een nieuw wachtwoord in en maak nieuwe herstelcodes;'],
    'a recovery code used' => [AccountChange::RecoveryCodeUsed, 'Log in met een code in je mail, stel een nieuw wachtwoord in en maak nieuwe herstelcodes;', 'Was jij dit niet? Log in met een code in je mail, stel een nieuw wachtwoord in en maak nieuwe herstelcodes;'],
    'a passkey added' => [AccountChange::PasskeyAdded, 'Log in met een code in je mail, verwijder deze passkey op Je account en stel een nieuw wachtwoord in;', 'Was jij dit niet? Log in met een code in je mail, verwijder deze passkey op Je account en stel een nieuw wachtwoord in;'],
    'a passkey removed' => [AccountChange::PasskeyRemoved, 'Voeg je eigen passkey daarna opnieuw toe.', 'Was jij dit niet? Log in met een code in je mail en stel een nieuw wachtwoord in; dan wordt elk ander apparaat uitgelogd. Voeg je eigen passkey daarna opnieuw toe.'],
]);

it('mails that a passkey was added, with its name and never its key', function (): void {
    $editor = Editor::factory()->create(['name' => 'Sanne de Vries']);
    $passkey = Passkey::factory()->for($editor)->create(['name' => 'Laptop <thuis>']);

    PasskeyAdded::dispatch($editor, $passkey->name, CHROME_ON_WINDOWS);
    app(DeferredCallbackCollection::class)->invoke();

    Notification::assertSentOnDemand(AccountChangedNotification::class, fn (AccountChangedNotification $notification): bool => $notification->change === AccountChange::PasskeyAdded
        && $notification->passkey === 'Laptop <thuis>');

    [$mail, $html, $text] = accountChangedMail();

    expect($mail->subject)->toContain('Er is een passkey toegevoegd aan je account voor')
        ->and($html)->toContain('Hoi Sanne, er is een passkey toegevoegd.')
        ->toContain('Vanaf nu kun je inloggen met je apparaat: met je vinger, je gezicht of je pincode.')
        ->toContain('Passkey toegevoegd: Laptop &lt;thuis&gt;')
        ->not->toContain('Laptop <thuis>')
        ->not->toContain($passkey->credential_id)
        ->and($text)->toContain('Hoi Sanne, er is een passkey toegevoegd aan je account voor')
        ->toContain('‘Laptop <thuis>’')
        ->not->toContain($passkey->credential_id);
});

it('mails that a passkey was removed and what still works', function (int $others, string $intro): void {
    $editor = Editor::factory()->create(['name' => 'Sanne de Vries']);
    $passkey = Passkey::factory()->for($editor)->create(['name' => 'Telefoon']);
    Passkey::factory()->for($editor)->count($others)->create();

    RemovePasskey::run(new PasskeyRemoval($editor, $passkey->id, CHROME_ON_WINDOWS));
    app(DeferredCallbackCollection::class)->invoke();

    [$mail, $html, $text] = accountChangedMail();

    expect($mail->subject)->toContain('Er is een passkey verwijderd uit je account voor')
        ->and($html)->toContain('Hoi Sanne, er is een passkey verwijderd.')
        ->toContain($intro)
        ->toContain('Passkey verwijderd: Telefoon')
        ->and($text)->toContain('de passkey ‘Telefoon’ is verwijderd uit je account voor');
})->with([
    'none left' => [0, 'Met de passkey ‘Telefoon’ kun je niet meer inloggen. Een code per mail werkt gewoon nog.'],
    'one left' => [1, 'Met de passkey ‘Telefoon’ kun je niet meer inloggen. Je andere passkey en een code per mail werken gewoon nog.'],
    'more left' => [2, 'Met de passkey ‘Telefoon’ kun je niet meer inloggen. Je andere passkeys en een code per mail werken gewoon nog.'],
]);

it('writes the mails of a passkey in English for an English CMS', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);
    app()->setLocale('en');
    $editor = Editor::factory()->create(['name' => 'Sanne de Vries']);

    PasskeyAdded::dispatch($editor, 'Telefoon', null);
    app(DeferredCallbackCollection::class)->invoke();

    [$mail, $html] = accountChangedMail();

    expect($mail->subject)->toContain('A passkey was added to your account for')
        ->and($html)->toContain('Passkey added: Telefoon');
});
