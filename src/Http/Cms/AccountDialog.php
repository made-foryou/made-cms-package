<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag as Messages;
use Illuminate\Support\ViewErrorBag;
use Made\CmsPackage\Access\Actions\CheckConfirmation;
use Made\CmsPackage\Access\Actions\CheckPassword;
use Made\CmsPackage\Access\Actions\FindPendingEmailChange;
use Made\CmsPackage\Access\Actions\StartPasskeyRegistration;
use Made\CmsPackage\Access\Actions\StartTwoFactorSetup;
use Made\CmsPackage\Access\Data\AccountOverview;
use Made\CmsPackage\Access\Data\ConfirmationCheck;
use Made\CmsPackage\Access\Data\EmailChangeLookup;
use Made\CmsPackage\Access\Data\PasskeyOverview;
use Made\CmsPackage\Access\Data\TwoFactorSetupRequest;
use Made\CmsPackage\Access\Enums\PasswordRequirement;
use Made\CmsPackage\Access\Exceptions\TwoFactorSetupNotAllowed;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Http\Launcher\Endpoints;
use Made\CmsPackage\Http\Responses\AccountRedirect;
use Made\CmsPackage\Http\Session\EditorSession;
use Made\CmsPackage\Support\Passkeys;
use Made\CmsPackage\Support\QrCode;
use Made\CmsPackage\Support\Site;

/**
 * The window of Je account its address asks for (?venster=), what it says and where its forms go. A sensitive window
 * (the password, design 5.4; two factor, 5.6 and 5.7; a new address, 5.10) first asks the editor to confirm it is them
 * (design 5.2 and 5.3), as long as they did not recently (CheckConfirmation); the address of confirming names the window
 * it is for (?voor=). A window it does not know, it leaves out. The windows of the address open in its card, the others
 * in the card Inloggen ('card').
 */
final class AccountDialog
{
    public const string CONFIRM = 'bevestigen';

    public const string PASSWORD = 'wachtwoord';

    public const string REMOVE_PASSWORD = 'wachtwoord-verwijderen';

    public const string TWO_FACTOR = 'tweestaps';

    public const string RECOVERY_CODES = 'herstelcodes';

    public const string EMAIL = 'e-mailadres';

    public const string EMAIL_CODE = 'e-mailadres-code';

    public const string EMAIL_DONE = 'e-mailadres-klaar';

    public const string PASSKEY = 'passkey';

    public const string PASSKEY_NAME = 'passkey-naam';

    public const string REMOVE_PASSKEY = 'passkey-verwijderen';

    /**
     * The windows that ask to confirm first.
     */
    private const array SENSITIVE = [self::PASSWORD, self::REMOVE_PASSWORD, self::TWO_FACTOR, self::EMAIL, self::PASSKEY, self::REMOVE_PASSKEY];

    /**
     * The window a confirmation leads on to, as an address or a form names it; null for anything else.
     */
    public static function after(mixed $window): ?string
    {
        return is_string($window) && in_array($window, self::SENSITIVE, true) ? $window : null;
    }

    /**
     * What a window is about, carried from its route through confirming to the window itself: the passkey to remove.
     * Anything else, or an id that is no number, carries nothing.
     *
     * @return array<string, string>
     */
    public static function subject(Request $request, ?string $window): array
    {
        $passkey = $request->route('passkey') ?? $request->input('passkey');

        return $window === self::REMOVE_PASSKEY && is_string($passkey) && preg_match('/^[1-9]\d{0,17}$/', $passkey) === 1
            ? ['passkey' => $passkey]
            : [];
    }

    /**
     * Whether a window, as an address or a form names it, belongs to the card E-mailadres.
     */
    public static function ofEmail(mixed $window): bool
    {
        return in_array($window, [self::EMAIL, self::EMAIL_CODE, self::EMAIL_DONE], true);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function of(Request $request, Editor $editor, AccountOverview $account, string $locale): ?array
    {
        $asked = $request->query('venster');
        $dialog = self::open($request, $editor, $account, $locale);

        return $dialog === null ? null : [
            ...$dialog,
            'card' => self::ofEmail($asked === self::CONFIRM ? $request->query('voor') : $asked) ? 'email' : 'login',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function open(Request $request, Editor $editor, AccountOverview $account, string $locale): ?array
    {
        $asked = $request->query('venster');

        if ($asked === self::RECOVERY_CODES) {
            return self::recoveryCodes($request, $editor, $account, $locale);
        }

        if ($asked === self::EMAIL_DONE) {
            return self::emailDone($request);
        }

        // A name changes no login, so its window asks no confirmation.
        if ($asked === self::PASSKEY_NAME) {
            return self::passkeyName($request, $account);
        }

        if ($asked === self::EMAIL_CODE) {
            $waiting = FindPendingEmailChange::run(new EmailChangeLookup($editor->id, EditorSession::of($request)->binding()));

            if ($waiting !== null) {
                return self::emailCode($waiting, $locale);
            }

            // The code no longer works in this browser: the window of a new address takes its place, with why.
            $asked = self::EMAIL;
        }

        $for = self::after($asked === self::CONFIRM ? $request->query('voor') : $asked);

        // Without a password there is nothing to remove: that window is left out, as an unknown one.
        if ($for === self::REMOVE_PASSWORD && ! $account->hasPassword) {
            $for = null;
        }

        // While the old address can still undo the last change the address stays: the card says until when.
        if ($for === self::EMAIL && $account->emailLockedUntil !== null) {
            $for = null;
        }

        // A site no browser makes a passkey for, or an editor with as many as one may have, has no button to add one.
        if ($for === self::PASSKEY && (! $account->passkeysSupported || count($account->passkeys) >= StartPasskeyRegistration::MAX_PASSKEYS)) {
            $for = null;
        }

        if ($for === self::REMOVE_PASSKEY && self::passkeyOf($account, self::subject($request, $for)['passkey'] ?? null) === null) {
            $for = null;
        }

        if ($asked !== self::CONFIRM && $for === null) {
            return null;
        }

        // Without a password, two factor only says it needs one (design 5.8): nothing changes, so nothing to confirm.
        if ($for === self::TWO_FACTOR && ! $account->hasPassword) {
            return self::twoFactorNeedsPassword();
        }

        if (! CheckConfirmation::run(new ConfirmationCheck(EditorSession::of($request)->verifiedAt()))) {
            return self::confirm($request, $account, $for, $locale);
        }

        return match ($for) {
            self::PASSWORD => self::password($request, $account, $locale),
            self::REMOVE_PASSWORD => self::removePassword($account, $locale),
            self::TWO_FACTOR => $account->twoFactorSince === null ? self::twoFactorSetup($request, $editor) : self::twoFactor($account, $locale),
            self::EMAIL => self::email(FindPendingEmailChange::run(new EmailChangeLookup($editor->id, EditorSession::of($request)->binding()))),
            self::PASSKEY => self::passkey(),
            self::REMOVE_PASSKEY => self::removePasskey($request, $account, $locale),
            default => null,
        };
    }

    /**
     * Confirming with the password (and a code from the app when two factor is on), or with a code by mail: at once
     * for an editor without a password, once it was sent (?met=code), after a button that sends it.
     *
     * @return array<string, mixed>
     */
    private static function confirm(Request $request, AccountOverview $account, ?string $for, string $locale): array
    {
        $text = fn (string $key, array $replace = []): string => (string) __('made-cms-package::account.page.confirm.'.$key, $replace, $locale);
        $minutes = config()->integer('made-cms-package.auth.confirm_minutes');
        $twoFactor = $account->twoFactorSince !== null;

        $step = match (true) {
            $request->query('met') === 'code' => 'code',
            $account->hasPassword => 'password',
            default => 'send',
        };

        $why = $text(match ($for) {
            self::PASSWORD => $account->hasPassword ? 'why.password_change' : 'why.password_set',
            self::REMOVE_PASSWORD => 'why.password_remove',
            self::TWO_FACTOR => $twoFactor ? 'why.two_factor_manage' : 'why.two_factor_enable',
            self::EMAIL => 'why.email',
            self::PASSKEY => 'why.passkey_add',
            self::REMOVE_PASSKEY => 'why.passkey_remove',
            default => 'why.none',
        }, ['minutes' => $minutes]);

        $how = match ($step) {
            'password' => $text($twoFactor ? 'how.password_two_factor' : 'how.password'),
            'send' => $text('how.send'),
            'code' => '',
        };

        return [
            'kind' => 'confirm',
            'step' => $step,
            'for' => $for ?? '',
            'subject' => self::subject($request, $for),
            'twoFactor' => $twoFactor,
            'email' => $account->email,
            'intro' => trim($why.' '.$how),
            'sent' => $text('sent', ['email' => $account->email, 'minutes' => config()->integer('made-cms-package.login_code.ttl_minutes')]),
            'foot' => $text('foot', ['minutes' => $minutes]),
            'passwordUrl' => Endpoints::url('made-cms-package.account.confirm.password'),
            'sendUrl' => Endpoints::url('made-cms-package.account.confirm.code'),
            'verifyUrl' => Endpoints::url('made-cms-package.account.confirm.code.verify'),
            'closeUrl' => $for === self::EMAIL ? AccountRedirect::email(absolute: false) : AccountRedirect::login(absolute: false),
        ];
    }

    /**
     * Setting or changing the password, with the requirements it has to meet: after a refusal each says whether the
     * password met it (a check only the server can make for the data breach).
     *
     * @return array<string, mixed>
     */
    private static function password(Request $request, AccountOverview $account, string $locale): array
    {
        $text = fn (string $key, array $replace = []): string => (string) __('made-cms-package::account.page.password.'.$key, $replace, $locale);
        $errors = self::errors($request);

        // Too long is said under the field: hardly anyone gets there, so it is no line of the list.
        $shown = array_values(array_filter(
            CheckPassword::make()->requirements(),
            fn (PasswordRequirement $requirement): bool => $requirement !== PasswordRequirement::MaximumLength,
        ));
        $refused = array_any($shown, fn (PasswordRequirement $requirement): bool => $errors->has('requirement.'.$requirement->value));

        return [
            'kind' => 'password',
            'title' => $text($account->hasPassword ? 'change' : 'set'),
            'email' => $account->email,
            'minimum' => CheckPassword::MINIMUM_LENGTH,
            'requirements' => array_map(fn (PasswordRequirement $requirement): array => [
                'key' => $requirement->value,
                'label' => $text('requirements.'.$requirement->value, ['min' => CheckPassword::MINIMUM_LENGTH]),
                'met' => $refused ? ! $errors->has('requirement.'.$requirement->value) : null,
            ], $shown),
            'url' => Endpoints::url('made-cms-package.account.password'),
            'removeUrl' => $account->hasPassword ? AccountRedirect::window(self::REMOVE_PASSWORD, absolute: false) : null,
            'closeUrl' => AccountRedirect::login(absolute: false),
        ];
    }

    /**
     * Removing the password (design 5.5), with what then happens: two factor goes along when it is on.
     *
     * @return array<string, mixed>
     */
    private static function removePassword(AccountOverview $account, string $locale): array
    {
        $text = fn (string $key): string => (string) __('made-cms-package::account.page.remove_password.'.$key, [], $locale);

        return [
            'kind' => 'remove-password',
            'consequences' => [
                ['text' => $text($account->twoFactorSince === null ? 'consequences.code' : 'consequences.code_two_factor'), 'tone' => 'let'],
                ['text' => $text('consequences.devices'), 'tone' => 'let'],
                ['text' => $text('consequences.mail'), 'tone' => ''],
            ],
            'url' => Endpoints::url('made-cms-package.account.password.remove'),
            'closeUrl' => AccountRedirect::login(absolute: false),
        ];
    }

    /**
     * Turning two factor on, step 1 of 2 (design 5.6): the code to scan or the key to type over, and the field of a code
     * from the app. The key is new the first time and stays the same in this browser until two factor is on, also after
     * a reload or a wrong code.
     *
     * @return array<string, mixed>|null
     */
    private static function twoFactorSetup(Request $request, Editor $editor): ?array
    {
        $session = EditorSession::of($request);
        $setup = $session->pendingTwoFactorSetup($editor->id);

        if ($setup === null) {
            try {
                $setup = StartTwoFactorSetup::run(new TwoFactorSetupRequest($editor));
            } catch (TwoFactorSetupNotAllowed) {
                return null;
            }

            $session->holdTwoFactorSetup($editor->id, $setup);
        }

        return [
            'kind' => 'two-factor-setup',
            'qr' => QrCode::svg($setup->otpauthUrl),
            'key' => implode(' ', str_split($setup->secret, 4)),
            'url' => Endpoints::url('made-cms-package.account.two-factor'),
            'closeUrl' => AccountRedirect::login(absolute: false),
        ];
    }

    /**
     * Managing two factor once it is on (design 5.7): since when, the recovery codes left, new codes and turning it off.
     * Without the app the editor turns it off here, after confirming with a code by mail.
     *
     * @return array<string, mixed>
     */
    private static function twoFactor(AccountOverview $account, string $locale): array
    {
        $text = fn (string $key, array $replace = []): string => (string) __('made-cms-package::account.page.two_factor.manage.'.$key, $replace, $locale);

        return [
            'kind' => 'two-factor',
            'title' => $text('title', ['date' => $account->twoFactorSince === null ? '' : Day::date($account->twoFactorSince, $locale)]),
            'left' => trans_choice('made-cms-package::account.page.two_factor.manage.left', $account->recoveryCodesLeft, [
                'left' => $account->recoveryCodesLeft,
                'total' => $account->recoveryCodes,
            ], $locale),
            'regenerateUrl' => Endpoints::url('made-cms-package.account.two-factor.recovery-codes'),
            'disableUrl' => Endpoints::url('made-cms-package.account.two-factor.disable'),
            'closeUrl' => AccountRedirect::login(absolute: false),
        ];
    }

    /**
     * Two factor belongs to logging in with a password (design 5.8): first a password, or let it be.
     *
     * @return array<string, mixed>
     */
    private static function twoFactorNeedsPassword(): array
    {
        return [
            'kind' => 'two-factor-password',
            'passwordUrl' => AccountRedirect::window(self::PASSWORD, absolute: false),
            'closeUrl' => AccountRedirect::login(absolute: false),
        ];
    }

    /**
     * The new recovery codes (design 5.6, step 2), on the page right after they were made only, to copy, download or
     * print. Later the window says they show once, and where new ones are made.
     *
     * @return array<string, mixed>|null
     */
    private static function recoveryCodes(Request $request, Editor $editor, AccountOverview $account, string $locale): ?array
    {
        $shown = EditorSession::of($request)->recoveryCodes($editor->id);

        if ($shown === null) {
            return $account->twoFactorSince === null ? null : [
                'kind' => 'recovery-codes-gone',
                'manageUrl' => AccountRedirect::window(self::TWO_FACTOR, absolute: false),
                'closeUrl' => AccountRedirect::login(absolute: false),
            ];
        }

        $file = (string) __('made-cms-package::account.page.two_factor.codes.file', [
            'site' => Site::name(),
            'email' => $account->email,
            'codes' => implode("\n", $shown['codes']),
        ], $locale);

        return [
            'kind' => 'recovery-codes',
            'enabled' => $shown['enabled'],
            'codes' => $shown['codes'],
            'download' => 'data:text/plain;charset=utf-8,'.rawurlencode($file),
            'doneUrl' => AccountRedirect::login(absolute: false),
        ];
    }

    /**
     * A new address, step 1 of 2 (design 5.10): a code goes to it, and only that code changes the address. The address
     * this browser still waits for is filled in, so a new code for it is one click.
     *
     * @return array<string, mixed>
     */
    private static function email(?string $waiting): array
    {
        return [
            'kind' => 'email',
            'email' => $waiting ?? '',
            'url' => Endpoints::url('made-cms-package.account.email'),
            'closeUrl' => AccountRedirect::email(absolute: false),
        ];
    }

    /**
     * The code from the mail on the new address, step 2 of 2 (design 5.11), while this browser waits for one. The code
     * itself proves the new address, so this window asks no confirmation.
     *
     * @return array<string, mixed>
     */
    private static function emailCode(string $email, string $locale): array
    {
        return [
            'kind' => 'email-code',
            'sent' => (string) __('made-cms-package::account.page.email.code.sent', [
                'email' => $email,
                'minutes' => config()->integer('made-cms-package.login_code.ttl_minutes'),
            ], $locale),
            'url' => Endpoints::url('made-cms-package.account.email.verify'),
            'resendUrl' => AccountRedirect::window(self::EMAIL, absolute: false),
            'closeUrl' => AccountRedirect::email(absolute: false),
        ];
    }

    /**
     * The address changed (design 5.12), on the page right after the change only.
     *
     * @return array<string, mixed>|null
     */
    private static function emailDone(Request $request): ?array
    {
        $changed = AccountRedirect::changedEmail($request);

        return $changed === null ? null : [
            'kind' => 'email-done',
            'email' => $changed['email'],
            'previous' => $changed['previous'],
            'closeUrl' => AccountRedirect::email(absolute: false),
        ];
    }

    /**
     * Adding a passkey (design 9.2): what it is, and the button that hands the browser the options. The script shows
     * waiting for the device (9.3) and what went wrong (9.7 to 9.9) from the templates of the window.
     *
     * @return array<string, mixed>
     */
    private static function passkey(): array
    {
        return [
            'kind' => 'passkey',
            'script' => LauncherAssetController::url('passkey.js'),
            'site' => Passkeys::relyingPartyId(),
            'max' => StartPasskeyRegistration::MAX_PASSKEYS,
            'config' => [
                'options' => Endpoints::url('made-cms-package.account.passkeys.options'),
                'add' => Endpoints::url('made-cms-package.account.passkeys'),
            ],
            'closeUrl' => AccountRedirect::login(absolute: false),
        ];
    }

    /**
     * The name of a passkey (design 9.4): right after adding it, with the name after the browser filled in, or later.
     *
     * @return array<string, mixed>|null
     */
    private static function passkeyName(Request $request, AccountOverview $account): ?array
    {
        $id = $request->query('passkey');
        $passkey = self::passkeyOf($account, is_string($id) ? $id : null);

        return $passkey === null ? null : [
            'kind' => 'passkey-name',
            'new' => EditorSession::of($request)->isNewPasskey($passkey->id),
            'name' => $passkey->name,
            'url' => Endpoints::url('made-cms-package.account.passkeys.rename', ['passkey' => (string) $passkey->id]),
            'closeUrl' => AccountRedirect::login(absolute: false),
        ];
    }

    /**
     * Removing a passkey (design 9.10), once the editor confirmed it is them; keeping it has the focus.
     *
     * @return array<string, mixed>|null
     */
    private static function removePasskey(Request $request, AccountOverview $account, string $locale): ?array
    {
        $passkey = self::passkeyOf($account, self::subject($request, self::REMOVE_PASSKEY)['passkey'] ?? null);
        $others = count($account->passkeys) - 1;

        return $passkey === null ? null : [
            'kind' => 'remove-passkey',
            'name' => $passkey->name,
            'intro' => (string) __('made-cms-package::account.page.passkey.remove.intro', [], $locale).' '.($others > 0
                ? trans_choice('made-cms-package::account.page.passkey.remove.others', $others, [], $locale)
                : (string) __('made-cms-package::account.page.passkey.remove.alone', [], $locale)),
            'url' => Endpoints::url('made-cms-package.account.passkeys.remove', ['passkey' => (string) $passkey->id]),
            'closeUrl' => AccountRedirect::login(absolute: false),
        ];
    }

    private static function passkeyOf(AccountOverview $account, ?string $id): ?PasskeyOverview
    {
        return array_find($account->passkeys, fn (PasskeyOverview $passkey): bool => (string) $passkey->id === $id);
    }

    private static function errors(Request $request): MessageBag
    {
        $errors = $request->hasSession() ? $request->session()->get('errors') : null;

        return $errors instanceof ViewErrorBag ? $errors->getBag('default') : new Messages;
    }
}
