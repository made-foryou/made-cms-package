<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\SiteVersion;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    $this->travelTo(CarbonImmutable::parse('2027-01-20 10:00:00'));

    useReleaseNotes([
        '0.2.0' => [
            ...releaseNote('2026-12-02', fixed: ['menu' => 'Het menu bleef soms open staan.']),
            'title' => 'Je site wordt beter gevonden',
            'lead' => 'Deze versie draait om Google.',
            'new' => [
                'meta' => ['title' => 'Meta-overzicht', 'text' => 'Alle titels op één plek.', 'screen' => 'meta-tags'],
                'pages' => ['title' => 'Links op een pagina', 'text' => 'Zie welke links er op een pagina staan.', 'screen' => 'pages'],
                'typo' => ['title' => 'Een plek die er niet is', 'text' => 'Zonder link.', 'screen' => 'meta-tag'],
                'plain' => ['title' => 'Iets zonder plek', 'text' => 'Ook zonder link.'],
            ],
            'improved' => ['moved' => 'Een verplaatste pagina stuurt bezoekers door.'],
        ],
        '0.1.0' => [...releaseNote('2026-11-27', new: ['first' => 'Bewerken op de site']), 'title' => 'De eerste versie'],
        '0.3.0' => [...releaseNote('2027-02-10', new: ['later' => 'Iets van later']), 'title' => 'Nog niet uitgebracht'],
    ]);
    runningPackage('v0.2.0');
});

function whatsNewPageFor(Editor $editor): string
{
    return (string) test()->actingAs($editor, 'made-cms')->get('made-cms/whats-new')->assertOk()->getContent();
}

it('serves the page on the cms prefix', function (): void {
    expect(route('made-cms-package.whats-new', [], false))->toBe('/made-cms/whats-new');
});

it('opens for every editor and is never stored by a cache, framed or indexed', function (Role $role): void {
    $response = $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')
        ->get('made-cms/whats-new')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<title>Wat is er nieuw · TTV Merwestad</title>', false)
        ->assertSee('<h1 id="made-cms-titel">Wat is er nieuw</h1>', false);

    expect($response->headers->getCacheControlDirective('no-store'))->toBeTrue();
})->with(Role::cases());

it('sends a guest to the login page', function (): void {
    $this->get('made-cms/whats-new')->assertRedirect(route('made-cms-package.login'));
});

it('lists every version up to the one that runs, the newest first', function (): void {
    $html = whatsNewPageFor(Editor::factory()->withRoles(Role::Admin)->create());

    expect($html)
        ->toContain('aria-label="Versie 0.2.0"')
        ->toContain('Je site wordt beter gevonden')
        ->toContain('Deze versie draait om Google.')
        ->toContain('Alle titels op één plek.')
        ->toContain('Een verplaatste pagina stuurt bezoekers door.')
        ->toContain('Het menu bleef soms open staan.')
        ->toContain('De eerste versie')
        ->toContain('Bewerken op de site')
        ->not->toContain('Nog niet uitgebracht')
        ->and(strpos($html, 'Versie 0.2.0'))->toBeLessThan(strpos($html, 'Versie 0.1.0'));
});

it('marks the version that runs and dates every version by its notes', function (): void {
    $html = whatsNewPageFor(Editor::factory()->create());

    expect($html)
        ->toContain('<span class="uitgavepil nu">Versie 0.2.0</span>')
        ->toContain('<span class="uitgavemeta">2 december 2026 · hier werk je nu mee</span>')
        ->toContain('<span class="uitgavepil">Versie 0.1.0</span>')
        ->toContain('<span class="uitgavemeta">27 november 2026</span>');
});

it('opens only the version that runs and folds every earlier version with its button, its title and lead in view', function (): void {
    $html = whatsNewPageFor(Editor::factory()->create());
    preg_match('/aria-label="Versie 0.2.0">(.*?)<\/section>/s', $html, $running);
    preg_match('/aria-label="Versie 0.1.0">(.*?)<\/section>/s', $html, $earlier);

    expect($running[1])
        ->toContain('<div class="uitgave-inhoud" id="made-cms-versie-0-2-0">')
        ->toContain('Alle titels op één plek.')
        ->not->toContain('data-whats-new-fold')
        ->and($earlier[1])
        ->toContain('<h3 class="uitgavetitel">De eerste versie</h3>')
        ->toContain('<div class="uitgave-inhoud" id="made-cms-versie-0-1-0" hidden >')
        ->toContain('<button type="button" class="uitgave-meer" aria-expanded="false" aria-controls="made-cms-versie-0-1-0" data-whats-new-fold data-text-folded="Lees wat er in 0.1.0 zat" data-text-open="Minder tonen" hidden><span>Lees wat er in 0.1.0 zat</span>');
});

it('folds a version the editor did not see before, because opening the page is reading it', function (): void {
    $html = whatsNewPageFor(Editor::factory()->sawWhatsNew('0.0.1')->create());

    expect($html)
        ->toContain('<div class="uitgave-inhoud" id="made-cms-versie-0-2-0">')
        ->toContain('<div class="uitgave-inhoud" id="made-cms-versie-0-1-0" hidden >');
});

it('loads the script that opens and closes an earlier version next to the script of the cms', function (): void {
    $html = whatsNewPageFor(Editor::factory()->create());

    expect($html)
        ->toContain('<script type="module" src="/made-cms/launcher/cms.js?v=')
        ->and(substr_count($html, '<script type="module" src="/made-cms/launcher/whats-new.js?v='))->toBe(1);
});

it('loads no script for the versions without notes', function (): void {
    useReleaseNotes([]);

    expect(whatsNewPageFor(Editor::factory()->create()))->not->toContain('whats-new.js');
});

it('leaves out a group a version has nothing in', function (): void {
    $html = whatsNewPageFor(Editor::factory()->create());
    preg_match('/aria-label="Versie 0.1.0">(.*?)<\/section>/s', $html, $first);

    expect($first[1])
        ->toContain('Nieuw')
        ->not->toContain('Verbeterd')
        ->not->toContain('Opgelost');
});

it('says which version this site runs and since when this site runs it', function (): void {
    SiteVersion::factory()->create(['version' => '0.2.0', 'first_ran_at' => CarbonImmutable::parse('2026-12-09 08:00:00')]);

    expect(whatsNewPageFor(Editor::factory()->create()))
        ->toContain('Jouw versie')
        ->toContain('<span class="jouwversie-nummer">0.2.0</span>')
        ->toContain('bijgewerkt op 9 december 2026');
});

it('says the day this site first runs a version, never as today', function (): void {
    expect(whatsNewPageFor(Editor::factory()->create()))->toContain('bijgewerkt op 20 januari');
});

it('links an item to its screen only for an editor who opens it', function (): void {
    $admin = whatsNewPageFor(Editor::factory()->withRoles(Role::Admin)->create());
    $manager = whatsNewPageFor(Editor::factory()->withRoles(Role::ContentManager)->create());

    expect($admin)
        ->toContain('href="/made-cms/meta-tags"')
        ->toContain('Naar Meta-overzicht')
        ->toContain('href="/made-cms/pages"')
        ->and($manager)
        ->toContain('Alle titels op één plek.')
        ->not->toContain('Naar Meta-overzicht')
        ->toContain('Naar Pagina’s');
});

it('gives no link for a screen that does not exist or an item without one', function (): void {
    $html = whatsNewPageFor(Editor::factory()->withRoles(Role::Admin)->create());

    expect($html)->toContain('Een plek die er niet is')
        ->and(substr_count($html, 'class="uitgave-link"'))->toBe(2);
});

it('notes the version that runs as seen', function (): void {
    $editor = Editor::factory()->sawWhatsNew('0.1.0')->create();

    whatsNewPageFor($editor);

    expect($editor->fresh()?->whats_new_seen)->toBe('0.2.0');
});

it('marks itself as the current menu item, not start, and says nothing is new any more', function (): void {
    $html = whatsNewPageFor(Editor::factory()->sawWhatsNew('0.1.0')->create());

    expect($html)
        ->toContain('<a class="navitem actief" href="/made-cms/whats-new" aria-current="page"><span class="merk" aria-hidden="true"></span>Wat is er nieuw</a>')
        ->toContain('<a class="navitem" href="/made-cms/start">')
        ->not->toContain('class="badge"')
        ->and(substr_count($html, 'aria-current="page"'))->toBe(1);
});

it('asks MADE for help only when there is a help url', function (): void {
    $editor = Editor::factory()->create();

    expect(whatsNewPageFor($editor))->not->toContain('Stuur MADE een bericht');

    config(['made-cms-package.mail.help_url' => 'https://made-foryou.nl/hulp']);

    expect(whatsNewPageFor($editor))
        ->toContain('Mis je iets, of werkt iets anders dan je verwacht?')
        ->toContain('<a href="https://made-foryou.nl/hulp">Stuur MADE een bericht</a>');
});

it('says there is nothing to read yet without notes', function (): void {
    useReleaseNotes([]);

    expect(whatsNewPageFor(Editor::factory()->create()))
        ->toContain('Er is nog niets te lezen.')
        ->not->toContain('Jouw versie')
        ->not->toContain('Alle versies');
});

it('speaks English when the launcher does', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);

    expect(whatsNewPageFor(Editor::factory()->withRoles(Role::Admin)->create()))
        ->toContain('<h1 id="made-cms-titel">What’s new</h1>')
        ->toContain('Your version')
        ->toContain('updated on 20 January')
        ->toContain('2 December 2026 · what you work with now')
        ->toContain('Go to Meta overview');
});
