<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\DescribeEditor;
use Made\CmsPackage\Access\Data\AccountOverview;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Http\Cms\AccountDialog;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Launcher\Appearance;
use Made\CmsPackage\Http\Launcher\Endpoints;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * The page Je account (design 5.1): who the editor is, how they log in and how the CMS looks for them, with the window
 * its address asks for (AccountDialog). It offers only what works: changing the address, setting, changing or removing
 * the password and turning two factor on, managing it or off.
 */
final class AccountResponse
{
    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     */
    public static function page(Request $request, Editor $editor, array $screens, AccountOverview $account): Response
    {
        $locale = Locale::launcher();
        $text = fn (string $key, array $replace = []): string => (string) __('made-cms-package::account.page.'.$key, $replace, $locale);
        $notice = AccountRedirect::loginNotice($request);

        return Shell::respond('made-cms-package-launcher::cms.account', $editor, $screens, null, [
            'heading' => DescribeEditor::run($editor)->name ?? $account->email,
            'intro' => $text('intro', [
                'site' => Site::name(),
                'roles' => implode(' · ', array_map(fn (Role $role): string => $role->label(), $account->roles)),
            ]),
            'name' => [
                'url' => Endpoints::url('made-cms-package.account.name'),
                'value' => $account->name,
                'saved' => AccountRedirect::justRenamed($request),
            ],
            'email' => [
                'address' => $account->email,
                'url' => $account->emailLockedUntil === null ? AccountRedirect::window(AccountDialog::EMAIL, absolute: false) : null,
                'locked' => self::emailLocked($account, $locale),
            ],
            'password' => [
                'text' => self::password($account, $locale),
                'action' => $text('login.password.'.($account->hasPassword ? 'change' : 'add')),
                'url' => AccountRedirect::window(AccountDialog::PASSWORD, absolute: false),
            ],
            'loginNotice' => $notice === null ? null : $text('login.notice.'.$notice, ['email' => $account->email]),
            'confirmNote' => $text('confirm_note', ['minutes' => config()->integer('made-cms-package.auth.confirm_minutes')]),
            'dialog' => AccountDialog::of($request, $editor, $account, $locale),
            'twoFactor' => [
                'on' => $account->twoFactorSince !== null,
                'text' => self::twoFactor($account, $locale),
                'action' => $text('login.two_factor.'.($account->twoFactorSince === null ? 'enable' : 'manage')),
                'url' => AccountRedirect::window(AccountDialog::TWO_FACTOR, absolute: false),
            ],
            'themes' => array_map(fn (Theme $theme): array => [
                'value' => $theme->value,
                'label' => (string) __('made-cms-package::account.theme.options.'.$theme->value, [], $locale),
                'pressed' => $theme === $account->theme,
                'appearance' => json_encode(Appearance::of($theme), JSON_THROW_ON_ERROR),
            ], Theme::cases()),
        ]);
    }

    /**
     * Since when the password is set, as far as the CMS knows (a password from before 0.7 has no day), else that it is
     * not.
     */
    private static function password(AccountOverview $account, string $locale): string
    {
        if ($account->passwordChangedAt !== null) {
            return (string) __('made-cms-package::account.page.login.password.set_on', ['date' => Day::date($account->passwordChangedAt, $locale)], $locale);
        }

        return (string) __('made-cms-package::account.page.login.password.'.($account->hasPassword ? 'set' : 'none'), [], $locale);
    }

    /**
     * From when the address can change again (design 5.13), while the old address can still undo the last change.
     */
    private static function emailLocked(AccountOverview $account, string $locale): ?string
    {
        if ($account->emailLockedUntil === null) {
            return null;
        }

        $hours = config()->integer('made-cms-package.auth.email_undo_hours');

        return trans_choice('made-cms-package::account.page.email.locked', $hours, [
            'moment' => Day::moment($account->emailLockedUntil, $locale),
            'hours' => $hours,
        ], $locale);
    }

    /**
     * Since when two factor is on and how many recovery codes are left, else why it is off.
     */
    private static function twoFactor(AccountOverview $account, string $locale): string
    {
        if ($account->twoFactorSince !== null) {
            return trans_choice('made-cms-package::account.page.login.two_factor.since', $account->recoveryCodes, [
                'date' => Day::date($account->twoFactorSince, $locale),
                'left' => $account->recoveryCodesLeft,
                'total' => $account->recoveryCodes,
            ], $locale);
        }

        return (string) __('made-cms-package::account.page.login.two_factor.'.($account->hasPassword ? 'off' : 'no_password'), [], $locale);
    }
}
