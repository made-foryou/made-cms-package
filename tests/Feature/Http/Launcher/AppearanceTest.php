<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Http\Launcher\Appearance;

it('follows the computer for the theme of the system', function (): void {
    expect(Appearance::of(Theme::System))->toBe([
        'theme' => 'system',
        'scheme' => 'light dark',
        'dark' => '(prefers-color-scheme: dark)',
        'colors' => ['light' => '#f3f1e8', 'dark' => '#0e2b26'],
    ]);
});

it('never loads the dark styles for the light theme', function (): void {
    expect(Appearance::of(Theme::Light))->toBe([
        'theme' => 'light',
        'scheme' => 'light',
        'dark' => 'not all',
        'colors' => ['light' => '#f3f1e8', 'dark' => '#f3f1e8'],
    ]);
});

it('always loads the dark styles for the dark theme', function (): void {
    expect(Appearance::of(Theme::Dark))->toBe([
        'theme' => 'dark',
        'scheme' => 'dark',
        'dark' => 'all',
        'colors' => ['light' => '#0e2b26', 'dark' => '#0e2b26'],
    ]);
});
