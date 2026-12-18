<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag as Messages;
use Illuminate\Support\ViewErrorBag;
use Made\CmsPackage\Access\Actions\CheckConfirmation;
use Made\CmsPackage\Access\Actions\CheckPassword;
use Made\CmsPackage\Access\Actions\StartTwoFactorSetup;
use Made\CmsPackage\Access\Data\AccountOverview;
use Made\CmsPackage\Access\Data\ConfirmationCheck;
use Made\CmsPackage\Access\Data\TwoFactorSetupRequest;
use Made\CmsPackage\Access\Enums\PasswordRequirement;
use Made\CmsPackage\Access\Exceptions\TwoFactorSetupNotAllowed;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Http\Launcher\Endpoints;
use Made\CmsPackage\Http\Responses\AccountRedirect;
use Made\CmsPackage\Http\Session\EditorSession;
use Made\CmsPackage\Support\QrCode;
use Made\CmsPackage\Support\Site;

/**
 * The window of Je account its address asks for (?venster=), what it says and where its forms go. A sensitive window
 * (the password, design 5.4; two factor, 5.6 and 5.7) first asks the editor to confirm it is them (design 5.2 and 5.3),
 * as long as they did not recently (CheckConfirmation); the address of confirming names the window it is for (?voor=).
 * A window it does not know, it leaves out.
 */
final class AccountDialog
{
    public const string CONFIRM = 'bevestigen';

    public const string PASSWORD = 'wachtwoord';

    public const string REMOVE_PASSWORD = 'wachtwoord-verwijderen';

    public const string TWO_FACTOR = 'tweestaps';

    public const string RECOVERY_CODES = 'herstelcodes';

    /**
     * The windows that ask to confirm first.
     */
    private const array SENSITIVE = [self::PASSWORD, self::REMOVE_PASSWORD, self::TWO_FACTOR];

    /**
     * The window a confirmation leads on to, as an address or a form names it; null for anything else.
     */
    public static function after(mixed $window): ?string
    {
        return is_string($window) && in_array($window, self::SENSITIVE, true) ? $window : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function of(Request $request, Editor $editor, AccountOverview $account, string $locale): ?array
    {
        $asked = $request->query('venster');

        if ($asked === self::RECOVERY_CODES) {
            return self::recoveryCodes($request, $editor, $account, $locale);
        }

        $for = self::after($asked === self::CONFIRM ? $request->query('voor') : $asked);

        // Without a password there is nothing to remove: that window is left out, as an unknown one.
        if ($for === self::REMOVE_PASSWORD && ! $account->hasPassword) {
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
            'twoFactor' => $twoFactor,
            'email' => $account->email,
            'intro' => trim($why.' '.$how),
            'sent' => $text('sent', ['email' => $account->email, 'minutes' => config()->integer('made-cms-package.login_code.ttl_minutes')]),
            'foot' => $text('foot', ['minutes' => $minutes]),
            'passwordUrl' => Endpoints::url('made-cms-package.account.confirm.password'),
            'sendUrl' => Endpoints::url('made-cms-package.account.confirm.code'),
            'verifyUrl' => Endpoints::url('made-cms-package.account.confirm.code.verify'),
            'closeUrl' => AccountRedirect::login(absolute: false),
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

    private static function errors(Request $request): MessageBag
    {
        $errors = $request->hasSession() ? $request->session()->get('errors') : null;

        return $errors instanceof ViewErrorBag ? $errors->getBag('default') : new Messages;
    }
}
