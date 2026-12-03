<?php

declare(strict_types=1);

use Dom\HTMLDocument;
use Dom\HTMLElement;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useReleaseNotes([
        '0.1.0' => releaseNote('2026-11-27', new: ['first' => 'Bewerken op de site']),
        '0.2.0' => releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']),
    ]);
    runningPackage('v0.2.0');
});

function accountEditor(): Editor
{
    return Editor::factory()->withRoles(Role::Admin, Role::ContentManager)->sawWhatsNew('0.2.0')->create([
        'name' => 'Menno Tempelaar',
        'email' => 'redacteur@example.com',
    ]);
}

/**
 * The account menu of a page of the CMS, or null without one.
 */
function accountMenuOf(string $html): ?HTMLElement
{
    $menu = HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelector('details.account[data-account]');

    return $menu instanceof HTMLElement ? $menu : null;
}

function squished(?string $text): string
{
    return trim((string) preg_replace('/\s+/u', ' ', (string) $text));
}

it('puts the account menu in the header of the shell, with the name, the roles and the e-mail address', function (): void {
    $html = (string) $this->actingAs(accountEditor(), 'made-cms')->get('made-cms/start')->assertOk()->getContent();
    $menu = accountMenuOf($html);
    $button = $menu?->querySelector('summary.avatarknop');

    expect($menu?->parentElement?->className)->toBe('kopbalk-rechts')
        ->and($button?->getAttribute('aria-haspopup'))->toBe('menu')
        // The browser says whether a summary is expanded; account.js says it from the first time it opens.
        ->and($button?->hasAttribute('aria-expanded'))->toBeFalse()
        ->and($button?->getAttribute('aria-controls'))->toBe('made-cms-account')
        ->and($button?->getAttribute('aria-label'))->toBe('Accountmenu van Menno')
        ->and(squished($button?->textContent))->toBe('M Menno Admin · Contentbeheerder')
        ->and(squished($menu?->querySelector('.accountmenu-naam')?->textContent))->toBe('Menno Tempelaar')
        ->and(squished($menu?->querySelector('.accountmenu-kopje .klein')?->textContent))->toBe('Admin · Contentbeheerder · redacteur@example.com')
        ->and($menu?->querySelector('[role="menu"]')?->getAttribute('aria-describedby'))->toBe('made-cms-account-kopje')
        ->and($html)->toMatch('/<script type="module" src="\/made-cms\/launcher\/account\.js\?v=[0-9a-f]{12}"/');
});

it('leads from the menu of the shell to the page of what is new, with the version that runs', function (): void {
    $item = accountMenuOf((string) $this->actingAs(accountEditor(), 'made-cms')->get('made-cms/start')->getContent())
        ?->querySelector('a[data-account-whats-new]');

    expect($item?->getAttribute('href'))->toBe('/made-cms/whats-new')
        ->and($item?->getAttribute('role'))->toBe('menuitem')
        ->and($item?->hasAttribute('data-whats-new-open'))->toBeFalse()
        ->and($item?->hasAttribute('hidden'))->toBeFalse()
        ->and(squished($item?->textContent))->toBe('Wat is er nieuw versie 0.2.0');
});

it('leaves what is new out of the menu without notes for editors', function (): void {
    useReleaseNotes([]);

    $menu = accountMenuOf((string) $this->actingAs(accountEditor(), 'made-cms')->get('made-cms/start')->getContent());

    expect($menu)->not->toBeNull()
        ->and($menu?->querySelector('[data-account-whats-new]'))->toBeNull();
});

it('logs out from the menu of the shell with a plain form', function (): void {
    $form = accountMenuOf((string) $this->actingAs(accountEditor(), 'made-cms')->get('made-cms/pages')->getContent())
        ?->querySelector('form[data-account-logout]');

    expect($form?->getAttribute('method'))->toBe('post')
        ->and($form?->getAttribute('action'))->toBe('/made-cms/logout')
        ->and($form?->querySelector('input[name="_token"]')?->getAttribute('value'))->toBe(session()->token())
        ->and($form?->querySelector('button[type="submit"]')?->getAttribute('role'))->toBe('menuitem')
        ->and(squished($form?->textContent))->toBe('Uitloggen overal op dit apparaat');
});

it('names an editor without a name by the e-mail address in the menu', function (): void {
    $editor = Editor::factory()->withRoles(Role::Admin)->create(['name' => ' ', 'email' => 'redacteur@example.com']);
    $menu = accountMenuOf((string) $this->actingAs($editor, 'made-cms')->get('made-cms/start')->getContent());

    expect(squished($menu?->querySelector('.accountmenu-naam')?->textContent))->toBe('redacteur@example.com')
        ->and($menu?->querySelector('summary')?->getAttribute('aria-label'))->toBe('Accountmenu van R');
});

it('says the account menu in English', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);

    $menu = accountMenuOf((string) $this->actingAs(accountEditor(), 'made-cms')->get('made-cms/start')->getContent());

    expect($menu?->querySelector('summary')?->getAttribute('aria-label'))->toBe('Account menu of Menno')
        ->and(squished($menu?->querySelector('[data-account-whats-new]')?->textContent))->toBe('What’s new version 0.2.0')
        ->and(squished($menu?->querySelector('form[data-account-logout]')?->textContent))->toBe('Log out everywhere on this device');
});

function accountEditShell(): string
{
    $page = Page::factory()->at('/over-ons')->create();

    return (string) test()->actingAs(accountEditor(), 'made-cms')->get('made-cms/pages/'.$page->id.'/edit')->assertOk()->getContent();
}

it('puts the account menu in the bar of the edit shell, with only the round avatar', function (): void {
    $html = accountEditShell();
    $menu = accountMenuOf($html);

    expect($menu?->className)->toBe('account account-edit')
        ->and($menu?->parentElement?->className)->toBe('bewerkbalk-rechts')
        ->and(squished($menu?->querySelector('summary')?->textContent))->toBe('M')
        ->and($menu?->querySelector('summary')?->getAttribute('aria-label'))->toBe('Accountmenu van Menno')
        ->and(squished($menu?->querySelector('.accountmenu-kopje .klein')?->textContent))->toBe('Admin · Contentbeheerder · redacteur@example.com')
        ->and($menu?->querySelector('form[data-account-logout]')?->getAttribute('action'))->toBe('/made-cms/logout')
        ->and($menu?->querySelector('form[data-account-logout] input[name="_token"]')?->getAttribute('value'))->toBe(session()->token())
        ->and($html)->toMatch('/<script type="module" src="\/made-cms\/launcher\/account\.js\?v=[0-9a-f]{12}"/');
});

it('opens the panel of what is new from the menu of the edit shell, also without news', function (): void {
    $html = accountEditShell();
    $item = accountMenuOf($html)?->querySelector('a[data-account-whats-new]');

    expect($item?->getAttribute('href'))->toBe('/made-cms/whats-new')
        ->and($item?->hasAttribute('data-whats-new-open'))->toBeTrue()
        ->and($item?->getAttribute('target'))->toBe('_blank')
        ->and($item?->getAttribute('rel'))->toBe('noopener')
        ->and(squished($item?->textContent))->toBe('Wat is er nieuw versie 0.2.0')
        // The editor saw 0.2.0: no line in the bar, but the panel the item opens is there.
        ->and($html)->not->toContain('bewerkbalk-nieuws')
        ->toContain('<dialog class="nieuwpaneel"')
        ->toMatch('/<script type="module" src="\/made-cms\/launcher\/whats-new\.js\?v=[0-9a-f]{12}"/');
});
