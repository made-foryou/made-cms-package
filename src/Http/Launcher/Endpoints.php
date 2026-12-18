<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Launcher;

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
        'two_factor' => 'made-cms-package.login.two-factor',
        'setup' => 'made-cms-package.two-factor.setup',
        'confirm' => 'made-cms-package.two-factor.confirm',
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
        return array_map(self::url(...), self::ROUTES);
    }

    /**
     * @param  array<string, string>  $parameters
     */
    public static function url(string $route, array $parameters = []): string
    {
        return request()->getBaseUrl().route($route, $parameters, false);
    }
}
