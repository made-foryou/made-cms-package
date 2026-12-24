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
     * The language of the package for a site in none of its languages.
     */
    private const string DEFAULT = 'en';

    /**
     * The configured locale when the package ships it, English otherwise; never raw translation keys.
     */
    public static function launcher(): string
    {
        $locale = config()->string('made-cms-package.launcher.locale', 'nl');

        return self::shipped($locale) ? $locale : self::DEFAULT;
    }

    /**
     * The language visitors read the package in: that of the site (app.locale), or else its fallback, as __() takes
     * it, and English when the package ships neither. For what an editor makes and visitors read, such as the label of
     * a field. Also within a request of the CMS, which speaks the other language.
     */
    public static function site(): string
    {
        $locale = app()->bound(self::SITE) ? app(self::SITE) : null;

        return array_find(
            [is_string($locale) ? $locale : app()->getLocale(), app()->getFallbackLocale()],
            self::shipped(...),
        ) ?? self::DEFAULT;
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

    private static function shipped(string $locale): bool
    {
        return app('translator')->hasForLocale('made-cms-package::launcher.title', $locale);
    }
}
