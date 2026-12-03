<?php

declare(strict_types=1);

/*
 * The server decides the theme through the media of the dark styles (Http\Launcher\Appearance), so a dark rule lives
 * only in a file of its own: one in the stylesheet itself would follow the computer whatever the editor chose.
 */

function launcherStyles(string $file): string
{
    return (string) file_get_contents(__DIR__.'/../../../resources/launcher/'.$file);
}

it('keeps every dark rule out of the stylesheets themselves', function (string $file): void {
    expect(launcherStyles($file))->not->toContain('prefers-color-scheme');
})->with(['cms.css', 'launcher.css']);

it('keeps the dark rules in a file of their own that asks the browser for dark controls', function (string $file, string $root): void {
    $styles = launcherStyles($file);

    expect($styles)->not->toContain('prefers-color-scheme')
        ->toMatch('/(^|\n)'.$root.'\s*\{[^}]*color-scheme: dark;/');
})->with([
    ['cms-dark.css', ':root'],
    ['launcher-dark.css', '\.paneel,\s*\.pagina'],
]);

it('asks the browser for light controls in the stylesheets themselves', function (string $file, string $root): void {
    expect(launcherStyles($file))->toMatch('/(^|\n)'.$root.'\s*\{[^}]*color-scheme: light;/');
})->with([
    ['cms.css', ':root'],
    ['launcher.css', '\.paneel'],
    ['launcher.css', '\.pagina'],
]);
