<?php

declare(strict_types=1);

use Made\CmsPackage\Support\Locale;

it('gives the language of the site for what visitors read, whatever language the CMS speaks', function (): void {
    config(['made-cms-package.launcher.locale' => 'nl']);
    app()->setLocale('en');

    expect(Locale::site())->toBe('en')
        ->and(Locale::launcher())->toBe('nl');
});

it('gives English for a site in a language the package does not have', function (): void {
    app()->setLocale('fr');

    expect(Locale::site())->toBe('en');
});

it('takes the fallback language of the site for a language the package does not have, as __() does', function (string $locale): void {
    app()->setLocale($locale);
    app()->setFallbackLocale('nl');

    expect(Locale::site())->toBe('nl');
})->with(['nl_NL', 'nl_BE', 'de']);

it('gives English when the package has neither the language of the site nor its fallback', function (): void {
    app()->setLocale('de');
    app()->setFallbackLocale('fr');

    expect(Locale::site())->toBe('en');
});
