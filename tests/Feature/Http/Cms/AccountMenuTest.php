<?php

declare(strict_types=1);

use Dom\HTMLDocument;
use Dom\HTMLElement;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Launcher\Appearance;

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

it('leads from the menu of the shell to the page Je account, in the same tab and before what is new', function (): void {
    $items = accountMenuOf((string) $this->actingAs(accountEditor(), 'made-cms')->get('made-cms/start')->getContent())
        ?->querySelectorAll('[role="menuitem"]');
    $item = $items?->item(0);

    expect($item?->getAttribute('href'))->toBe('/made-cms/account')
        ->and($item?->hasAttribute('data-account-page'))->toBeTrue()
        ->and($item?->hasAttribute('target'))->toBeFalse()
        ->and(squished($item?->textContent))->toBe('Je account')
        ->and($item?->querySelector('.pijl')?->getAttribute('aria-hidden'))->toBe('true')
        ->and($items?->item(1)?->hasAttribute('data-account-whats-new'))->toBeTrue();
});

it('opens Je account in a new tab from the menu of the edit shell', function (): void {
    $item = accountMenuOf(accountEditShell())?->querySelector('a[data-account-page]');

    expect($item?->getAttribute('href'))->toBe('/made-cms/account')
        ->and($item?->getAttribute('target'))->toBe('_blank')
        ->and($item?->getAttribute('rel'))->toBe('noopener');
});

it('marks no item of the side menu as current on Je account', function (): void {
    $html = (string) $this->actingAs(accountEditor(), 'made-cms')->get('made-cms/account')->getContent();

    expect($html)->not->toContain('class="navitem actief"')
        ->and(accountMenuOf($html)?->querySelector('a[data-account-page]')?->getAttribute('href'))->toBe('/made-cms/account');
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
        ->and(squished($menu?->querySelector('[data-account-page]')?->textContent))->toBe('Your account')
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

it('lets the editor choose the theme in the menu of the shell, with a form that works without a script', function (): void {
    $editor = Editor::factory()->withRoles(Role::Admin)->withTheme(Theme::Dark)->create(['email' => 'redacteur@example.com']);
    $menu = accountMenuOf((string) $this->actingAs($editor, 'made-cms')->get('made-cms/start')->getContent());
    $form = $menu?->querySelector('[role="menu"] > form.accountmenu-thema[data-account-theme]');
    $group = $form?->querySelector('.themakeuzes');
    $choices = [];

    foreach ($group?->querySelectorAll('button.themaknop') ?? [] as $button) {
        $choices[] = [
            'text' => squished($button->textContent),
            'value' => $button->getAttribute('value'),
            'role' => $button->getAttribute('role'),
            'checked' => $button->getAttribute('aria-checked'),
            'look' => json_decode((string) $button->getAttribute('data-appearance'), true),
        ];
    }

    expect($form?->getAttribute('method'))->toBe('post')
        ->and($form?->getAttribute('action'))->toBe('/made-cms/account/theme')
        ->and($form?->getAttribute('role'))->toBe('none')
        ->and($form?->hasAttribute('class') && ! str_contains((string) $form->getAttribute('class'), 'uitloggen'))->toBeTrue()
        ->and($form?->querySelector('input[name="_method"]')?->getAttribute('value'))->toBe('PUT')
        ->and($form?->querySelector('input[name="_token"]')?->getAttribute('value'))->toBe(session()->token())
        ->and(squished($form?->querySelector('.accountmenu-eyebrow')?->textContent))->toBe('Thema')
        ->and($group?->getAttribute('role'))->toBe('group')
        ->and($group?->getAttribute('aria-label'))->toBe('Thema')
        ->and($group?->getAttribute('aria-describedby'))->toBe('made-cms-account-thema')
        ->and(squished($menu?->querySelector('#made-cms-account-thema')?->textContent))->toBe('Werkt meteen en geldt voor je account, op elk apparaat.')
        ->and($menu?->querySelector('#made-cms-account-thema')?->getAttribute('aria-hidden'))->toBe('true')
        ->and($choices)->toBe([
            ['text' => 'Systeem', 'value' => 'system', 'role' => 'menuitemradio', 'checked' => 'false', 'look' => Appearance::of(Theme::System)],
            ['text' => 'Licht', 'value' => 'light', 'role' => 'menuitemradio', 'checked' => 'false', 'look' => Appearance::of(Theme::Light)],
            ['text' => 'Donker', 'value' => 'dark', 'role' => 'menuitemradio', 'checked' => 'true', 'look' => Appearance::of(Theme::Dark)],
        ]);
});

it('offers the theme in the menu of the edit shell too', function (): void {
    $html = accountEditShell();
    $form = accountMenuOf($html)?->querySelector('form[data-account-theme]');

    expect($form?->getAttribute('action'))->toBe('/made-cms/account/theme')
        ->and($form?->querySelector('[aria-checked="true"]')?->getAttribute('value'))->toBe('system')
        ->and($form?->querySelector('input[name="_token"]')?->getAttribute('value'))->toBe(session()->token());
});

it('says the theme in English', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);

    $menu = accountMenuOf((string) $this->actingAs(accountEditor(), 'made-cms')->get('made-cms/start')->getContent());

    expect(squished($menu?->querySelector('.themakeuzes')?->textContent))->toBe('System Light Dark')
        ->and(squished($menu?->querySelector('#made-cms-account-thema')?->textContent))->toBe('Works at once and holds for your account, on every device.');
});
