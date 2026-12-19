<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Launcher;

use Made\CmsPackage\Http\Cms\AccountDialog;

/**
 * The CMS urls the launcher script calls or links to, without scheme and host and with the base path of apps in a subdirectory.
 */
final class Endpoints
{
    private const array ROUTES = [
        'session' => 'made-cms-package.session',
        'email' => 'made-cms-package.login.email',
        'code' => 'made-cms-package.login.code',
        'verify' => 'made-cms-package.login.code.verify',
        'password' => 'made-cms-package.login.password',
        'passkey_options' => 'made-cms-package.login.passkey.options',
        'passkey' => 'made-cms-package.login.passkey',
        'two_factor' => 'made-cms-package.login.two-factor',
        'logout' => 'made-cms-package.logout',
        'start' => 'made-cms-package.start',
        'whats_new' => 'made-cms-package.whats-new',
        'account' => 'made-cms-package.account',
        'account_theme' => 'made-cms-package.account.theme',
    ];

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return [
            ...array_map(self::url(...), self::ROUTES),
            // Two factor is set up on Je account only, never in the launcher on a page of the site with its scripts.
            'two_factor_setup' => self::url('made-cms-package.account', ['venster' => AccountDialog::TWO_FACTOR]),
        ];
    }

    /**
     * @param  array<string, string>  $parameters
     */
    public static function url(string $route, array $parameters = []): string
    {
        return request()->getBaseUrl().route($route, $parameters, false);
    }
}
