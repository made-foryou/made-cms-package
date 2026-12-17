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

/**
 * A script that gives the top and bottom of the header, the menu and its last item, and the height of the window, in
 * whole pixels.
 */
function menuPlace(): string
{
    return <<<'JS'
        () => {
            const header = document.querySelector('.kopbalk').getBoundingClientRect();
            const menu = document.getElementById('made-cms-menu').getBoundingClientRect();
            const items = document.querySelectorAll('#made-cms-menu .navitem');
            const last = items[items.length - 1].getBoundingClientRect();

            return {
                headerTop: Math.round(header.top),
                headerBottom: Math.round(header.bottom),
                top: Math.round(menu.top),
                bottom: Math.round(menu.bottom),
                lastTop: Math.round(last.top),
                lastBottom: Math.round(last.bottom),
                window: window.innerHeight,
            };
        }
        JS;
}

it('keeps the header and the open menu under it in view while the page scrolls', function (): void {
    menuEditor(Role::ContentManager);
    Page::factory()->published()->inMenu(false)->count(40)->sequence(fn ($sequence): array => [
        'title' => 'Wedstrijdverslag '.($sequence->index + 1),
        'slug' => 'wedstrijdverslag-'.($sequence->index + 1),
    ])->create();

    $shell = shellWithOpenMenu('/made-cms/pages');

    $shell->script('() => window.scrollTo(0, 900)');

    $place = $shell->script(menuPlace());

    expect($shell->script('() => window.scrollY'))->toBe(900)
        ->and($place['headerTop'])->toBe(0)
        ->and($place['headerBottom'])->toBeGreaterThan(0)
        ->and($place['top'])->toBe($place['headerBottom'])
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

    $shell = shellWithOpenMenu('/made-cms/messages', height: 600);

    $shell->script("() => { window.scrollTo(0, document.documentElement.scrollHeight); const menu = document.getElementById('made-cms-menu'); menu.scrollTop = menu.scrollHeight; }");

    $place = $shell->script(menuPlace());

    expect($shell->script("() => { const menu = document.getElementById('made-cms-menu'); return menu.scrollHeight > menu.clientHeight && menu.scrollTop > 0; }"))->toBeTrue()
        ->and($place['headerTop'])->toBe(0)
        ->and($place['bottom'])->toBeLessThanOrEqual($place['window'])
        ->and($place['lastTop'])->toBeGreaterThanOrEqual($place['headerBottom'])
        ->and($place['lastBottom'])->toBeLessThanOrEqual($place['window']);
});

it('gives a short page with a short menu no scroll of its own', function (): void {
    menuEditor(Role::ContentManager);

    $shell = shellWithOpenMenu('/made-cms/messages');

    $place = $shell->script(menuPlace());

    expect($shell->script('() => document.documentElement.scrollHeight <= window.innerHeight'))->toBeTrue()
        ->and($place['top'])->toBe($place['headerBottom'])
        ->and($place['bottom'])->toBe($place['window'])
        ->and($shell->script("() => { const menu = document.getElementById('made-cms-menu'); return menu.scrollHeight > menu.clientHeight; }"))->toBeFalse();
});

it('keeps the card of a page in view under the header', function (): void {
    menuEditor(Role::ContentManager);
    $page = Page::factory()->published()->at('/teams')->create(['title' => 'Teams', 'slug' => 'teams']);

    $shell = visit('/made-cms/pages/'.$page->id)->resize(1280, 800);

    // The screen slides in; the card stands where it stays once it no longer moves.
    expect($shell->script(waitUntil("document.querySelector('.inhoud').getAnimations().length === 0")))->toBeTrue();

    $shell->script('() => window.scrollTo(0, 600)');

    $place = $shell->script(menuPlace());

    expect($shell->script('() => window.scrollY'))->toBeGreaterThan(0)
        ->and($place['headerTop'])->toBe(0)
        ->and($shell->script("() => Math.round(document.querySelector('.paginakort').getBoundingClientRect().top)"))->toBe($place['headerBottom'] + 24);
});

it('shows a card that its address points to below the header', function (): void {
    menuEditor(Role::ContentManager);
    $page = Page::factory()->published()->at('/teams')->create(['title' => 'Teams', 'slug' => 'teams']);

    $shell = visit('/made-cms/pages/'.$page->id.'#made-cms-share')->resize(1280, 800);

    // The screen slides in: scrolled to while it moves, the card would end as high as the slide had left to go.
    expect($shell->script(waitUntil("document.querySelector('.inhoud').getAnimations().length === 0")))->toBeTrue();

    $shell->script("() => document.getElementById('made-cms-share').scrollIntoView()");

    $place = $shell->script(menuPlace());

    expect($shell->script('() => window.scrollY'))->toBeGreaterThan(0)
        ->and($place['headerTop'])->toBe(0)
        ->and($shell->script("() => Math.round(document.getElementById('made-cms-share').getBoundingClientRect().top)"))->toBeGreaterThanOrEqual($place['headerBottom']);
});

it('lands on a card that its address points to below the header, as high as the card that stays in view, without help', function (): void {
    menuEditor(Role::ContentManager);
    $page = Page::factory()->published()->at('/teams')->create(['title' => 'Teams', 'slug' => 'teams']);

    // visit() drops a fragment, so the screen leads itself to the address with one, as a link or a redirect does.
    $shell = visit('/made-cms/pages/'.$page->id);
    $shell->script("() => location.assign('/made-cms/pages/{$page->id}?again=1#made-cms-share')");

    // The browser jumps to the card before the height of the header is known and while the screen slides in.
    expect($shell->script(waitUntil("location.search === '?again=1'")))->toBeTrue()
        ->and($shell->script(waitUntil(
            "document.querySelector('.inhoud').getAnimations().length === 0 && window.scrollY > 0"
            ." && Math.round(document.getElementById('made-cms-share').getBoundingClientRect().top) === Math.round(document.querySelector('.kopbalk').getBoundingClientRect().bottom) + 24",
        )))->toBeTrue();

    $shell->assertNoJavaScriptErrors();
});

it('lets the header scroll away on a phone, where it would take too much of the screen', function (): void {
    menuEditor(Role::ContentManager);
    Page::factory()->published()->inMenu(false)->count(20)->sequence(fn ($sequence): array => [
        'title' => 'Wedstrijdverslag '.($sequence->index + 1),
        'slug' => 'wedstrijdverslag-'.($sequence->index + 1),
    ])->create();

    $shell = visit('/made-cms/pages')->resize(390, 800);

    $shell->script('() => window.scrollTo(0, 900)');

    expect($shell->script('() => window.scrollY'))->toBe(900)
        ->and($shell->script("() => document.querySelector('.kopbalk').getBoundingClientRect().bottom <= 0"))->toBeTrue();
});
