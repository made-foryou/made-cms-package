<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\DecideTheme;
use Made\CmsPackage\Access\Data\LauncherVisitor;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;

it('follows the account of a logged-in editor, whatever this browser remembers', function (Theme $theme, ?Theme $browser): void {
    $editor = Editor::factory()->withTheme($theme)->make();

    expect(DecideTheme::run(new LauncherVisitor(ip: null, remembered: true, editor: $editor, browserTheme: $browser)))->toBe($theme);
})->with([
    'no cookie' => [Theme::Dark, null],
    'another theme in the cookie' => [Theme::Light, Theme::Dark],
    'the computer' => [Theme::System, Theme::Dark],
]);

it('follows what this browser remembers before the login', function (Theme $browser): void {
    expect(DecideTheme::run(new LauncherVisitor(ip: null, remembered: true, browserTheme: $browser)))->toBe($browser);
})->with([Theme::Light, Theme::Dark]);

it('follows the computer without a choice', function (): void {
    expect(DecideTheme::run(new LauncherVisitor(ip: null, remembered: false)))->toBe(Theme::System);
});

it('counts an editor whose theme the model does not hold yet as the computer', function (): void {
    $editor = new Editor(['name' => 'Redacteur', 'email' => 'redacteur@example.com']);

    expect(DecideTheme::run(new LauncherVisitor(ip: null, remembered: false, editor: $editor, browserTheme: Theme::Dark)))->toBe(Theme::System);
});
