<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

/**
 * The two languages of a site: that of everything an editor reads (the launcher, the CMS, its messages and the login
 * mail) and that of what visitors read.
 */
final class Locale
{
    /**
     * Where the language of the site stays while the CMS answers in its own.
     */
    private const string SITE = 'made-cms-package.site_locale';

    /**
     * The configured locale when the package ships it, English otherwise; never raw translation keys.
     */
    public static function launcher(): string
    {
        $locale = config()->string('made-cms-package.launcher.locale', 'nl');

        return self::shipped($locale);
    }

    /**
     * The language of the site (app.locale) when the package ships it, English otherwise: for what an editor makes and
     * visitors read, such as the label of a field. Also within a request of the CMS, which speaks the other language.
     */
    public static function site(): string
    {
        $locale = app()->bound(self::SITE) ? app(self::SITE) : null;

        return self::shipped(is_string($locale) ? $locale : app()->getLocale());
    }

    /**
     * Answers the rest of the request in the language of the launcher, and keeps that of the site for site(): the
     * first one only, for a second request of the same app finds the language of the launcher.
     */
    public static function speakLauncher(): void
    {
        if (! app()->bound(self::SITE)) {
            app()->instance(self::SITE, app()->getLocale());
        }

        app()->setLocale(self::launcher());
    }

    private static function shipped(string $locale): string
    {
        return app('translator')->hasForLocale('made-cms-package::launcher.title', $locale) ? $locale : 'en';
    }
}
