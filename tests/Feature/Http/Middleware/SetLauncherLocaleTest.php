<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Made\CmsPackage\Http\Middleware\SetLauncherLocale;
use Made\CmsPackage\Support\Locale;

function throughTheCms(): void
{
    (new SetLauncherLocale)->handle(Request::create('/made-cms/forms'), static fn (): Response => new Response);
}

it('answers in the language of the launcher and keeps the language of the site at hand', function (): void {
    config(['made-cms-package.launcher.locale' => 'nl']);
    app()->setLocale('en');

    throughTheCms();

    expect(app()->getLocale())->toBe('nl')
        ->and(Locale::site())->toBe('en');
});

it('still knows the language of the site at a second request of the same app', function (): void {
    app()->setLocale('en');

    throughTheCms();
    throughTheCms();

    expect(Locale::site())->toBe('en');
});
