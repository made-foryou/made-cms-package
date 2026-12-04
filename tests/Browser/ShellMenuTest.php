<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\FindRunningVersion;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);

    Page::factory()->published()->atPosition(0)->at('/')->create(['title' => 'Home', 'slug' => '']);
});

/**
 * Logs in an editor with these roles, who saw the notes of the version that runs, so no news takes a line of the shell.
 */
function menuEditor(Role ...$roles): void
{
    test()->actingAs(Editor::factory()->withRoles(...$roles)->sawWhatsNew(FindRunningVersion::run())->create(), 'made-cms');
}

/**
 * Opens a screen of the CMS at this height and opens its menu, as an editor does with the button.
 */
function shellWithOpenMenu(string $path, int $height = 800): mixed
{
    $shell = visit($path)->resize(1280, $height);

    $shell->click('.menuknop');

    expect($shell->script(waitUntil("document.documentElement.dataset.menu === 'open'")))->toBeTrue();

    return $shell;
}

/** A script that gives the top and bottom of the menu and of its last item, and the height of the window, in whole pixels. */
function menuPlace(): string
{
    return <<<'JS'
        () => {
            const menu = document.getElementById('made-cms-menu').getBoundingClientRect();
            const items = document.querySelectorAll('#made-cms-menu .navitem');
            const last = items[items.length - 1].getBoundingClientRect();

            return {
                top: Math.round(menu.top),
                bottom: Math.round(menu.bottom),
                lastTop: Math.round(last.top),
                lastBottom: Math.round(last.bottom),
                window: window.innerHeight,
            };
        }
        JS;
}

it('keeps the open menu in view while the page scrolls', function (): void {
    menuEditor(Role::ContentManager);
    Page::factory()->published()->inMenu(false)->count(40)->sequence(fn ($sequence): array => [
        'title' => 'Wedstrijdverslag '.($sequence->index + 1),
        'slug' => 'wedstrijdverslag-'.($sequence->index + 1),
    ])->create();

    $shell = shellWithOpenMenu('/made-cms/pages');

    $shell->script('() => window.scrollTo(0, 900)');

    $place = $shell->script(menuPlace());

    expect($shell->script('() => window.scrollY'))->toBe(900)
        ->and($place['top'])->toBe(0)
        ->and($place['bottom'])->toBe($place['window'])
        ->and($place['lastBottom'])->toBeLessThanOrEqual($place['window']);
});

it('scrolls a menu longer than the window on its own, up to its last item', function (): void {
    menuEditor(Role::Admin);
    Page::factory()->published()->count(30)->sequence(fn ($sequence): array => [
        'title' => 'Team '.($sequence->index + 1),
        'slug' => 'team-'.($sequence->index + 1),
        'position' => $sequence->index + 1,
    ])->create();

    $shell = shellWithOpenMenu('/made-cms/news', height: 600);

    $shell->script("() => { window.scrollTo(0, document.documentElement.scrollHeight); const menu = document.getElementById('made-cms-menu'); menu.scrollTop = menu.scrollHeight; }");

    $place = $shell->script(menuPlace());

    expect($shell->script("() => { const menu = document.getElementById('made-cms-menu'); return menu.scrollHeight > menu.clientHeight && menu.scrollTop > 0; }"))->toBeTrue()
        ->and($place['bottom'])->toBeLessThanOrEqual($place['window'])
        ->and($place['lastTop'])->toBeGreaterThanOrEqual(0)
        ->and($place['lastBottom'])->toBeLessThanOrEqual($place['window']);
});

it('gives a short page with a short menu no scroll of its own', function (): void {
    menuEditor(Role::ContentManager);

    $shell = shellWithOpenMenu('/made-cms/news');

    $place = $shell->script(menuPlace());

    expect($shell->script('() => document.documentElement.scrollHeight <= window.innerHeight'))->toBeTrue()
        ->and($place['bottom'])->toBe($place['window'])
        ->and($shell->script("() => { const menu = document.getElementById('made-cms-menu'); return menu.scrollHeight > menu.clientHeight; }"))->toBeFalse();
});
