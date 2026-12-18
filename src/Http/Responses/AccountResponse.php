<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\DescribeEditor;
use Made\CmsPackage\Access\Data\AccountOverview;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Launcher\Appearance;
use Made\CmsPackage\Http\Launcher\Endpoints;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * The page Je account (design 5.1): who the editor is, how they log in and how the CMS looks for them. It offers only
 * what works: changing the address, the password and two factor come with the issues that build them, until then the
 * page tells how they stand.
 */
final class AccountResponse
{
    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  bool  $renamed  the card Naam was saved right before
     */
    public static function page(Editor $editor, array $screens, AccountOverview $account, bool $renamed): Response
    {
        $locale = Locale::launcher();
        $text = fn (string $key, array $replace = []): string => (string) __('made-cms-package::account.page.'.$key, $replace, $locale);

        return Shell::respond('made-cms-package-launcher::cms.account', $editor, $screens, null, [
            'heading' => DescribeEditor::run($editor)->name ?? $account->email,
            'intro' => $text('intro', [
                'site' => Site::name(),
                'roles' => implode(' · ', array_map(fn (Role $role): string => $role->label(), $account->roles)),
            ]),
            'name' => [
                'url' => Endpoints::url('made-cms-package.account.name'),
                'value' => $account->name,
                'saved' => $renamed,
            ],
            'email' => $account->email,
            'password' => $text($account->hasPassword ? 'login.password.set' : 'login.password.none'),
            'twoFactor' => [
                'on' => $account->twoFactorSince !== null,
                'text' => self::twoFactor($account, $locale),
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
