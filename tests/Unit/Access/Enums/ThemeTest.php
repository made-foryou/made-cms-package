<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Theme;

it('stores the theme as a string value, system first', function (): void {
    expect(array_map(fn (Theme $theme): string => $theme->value, Theme::cases()))->toBe(['system', 'light', 'dark']);
});

it('names the theme in the language of the CMS', function (Theme $theme, string $nl, string $en): void {
    expect(__('made-cms-package::account.theme.options.'.$theme->value, [], 'nl'))->toBe($nl)
        ->and(__('made-cms-package::account.theme.options.'.$theme->value, [], 'en'))->toBe($en);

    app()->setLocale('nl');

    expect($theme->label())->toBe($nl);
})->with([
    [Theme::System, 'Systeem', 'System'],
    [Theme::Light, 'Licht', 'Light'],
    [Theme::Dark, 'Donker', 'Dark'],
]);
