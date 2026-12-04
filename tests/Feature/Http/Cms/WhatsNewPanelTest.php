<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;

beforeEach(function (): void {
    useReleaseNotes([
        '0.1.0' => [...releaseNote('2026-11-27', new: ['first' => 'Bewerken op de site']), 'title' => 'De eerste versie'],
        '0.2.0' => [...releaseNote('2026-12-02', new: ['meta' => 'Meta-overzicht']), 'title' => 'Je site wordt beter gevonden'],
        '0.2.1' => [...releaseNote('2026-12-09', fixed: ['menu' => 'Het menu bleef staan.']), 'title' => 'Een kleine reparatie'],
    ]);
    runningPackage('v0.2.1');
});

function pagesScreenOf(Editor $editor): string
{
    return (string) test()->actingAs($editor, 'made-cms')->get('made-cms/pages')->assertOk()->getContent();
}

/**
 * The panel of Wat is er nieuw on a screen, or null without one.
 */
function whatsNewPanelOf(string $html): ?string
{
    return preg_match('/<dialog class="nieuwpaneel".*?<\/dialog>/s', $html, $panel) === 1 ? $panel[0] : null;
}

/**
 * The card of a version in the panel.
 */
function panelVersion(string $panel, string $number): string
{
    preg_match('/<section class="uitgave" aria-label="(?:Versie|Version) '.preg_quote($number, '/').'">.*?<\/section>/s', $panel, $card);

    return $card[0] ?? '';
}

it('puts the pill, the panel and its script on a screen while there is news', function (): void {
    $html = pagesScreenOf(Editor::factory()->withRoles(Role::Admin)->sawWhatsNew('0.1.0')->create());
    $panel = whatsNewPanelOf($html);

    expect($panel)->not->toBeNull()
        ->toContain('data-whats-new')
        ->toContain('aria-labelledby="made-cms-nieuw-titel"')
        ->toContain('<h2 id="made-cms-nieuw-titel">Wat is er nieuw</h2>')
        ->toContain('aria-label="Sluiten" data-whats-new-close')
        ->toContain('&quot;seen_url&quot;:&quot;\/made-cms\/whats-new\/seen&quot;')
        ->toContain('&quot;csrf_token&quot;')
        ->and($html)->toMatch('/<script type="module" src="\/made-cms\/launcher\/whats-new\.js\?v=[0-9a-f]{12}"/')
        ->toContain('<a class="nieuwpil" href="/made-cms/whats-new" data-whats-new-open data-whats-new-news>');
});

it('leaves the pill, the panel and its script out without news', function (string $seen): void {
    $html = pagesScreenOf(Editor::factory()->withRoles(Role::Admin)->sawWhatsNew($seen)->create());

    expect(whatsNewPanelOf($html))->toBeNull()
        ->and($html)->not->toContain('whats-new.js')
        ->not->toContain('nieuwpil');
})->with([
    'every version seen' => '0.2.1',
    'only a fix not seen' => '0.2.0',
]);

it('opens the version that runs and the versions the editor did not see, and folds the others', function (): void {
    $panel = (string) whatsNewPanelOf(pagesScreenOf(Editor::factory()->withRoles(Role::Admin)->sawWhatsNew('0.1.0')->create()));

    expect(panelVersion($panel, '0.2.1'))
        ->toContain('Het menu bleef staan.')
        ->not->toContain('data-whats-new-fold')
        ->and(panelVersion($panel, '0.2.0'))
        ->toContain('<div class="uitgave-inhoud" id="made-cms-versie-0-2-0">')
        ->toContain('<button type="button" class="uitgave-meer" aria-expanded="true" aria-controls="made-cms-versie-0-2-0" data-whats-new-fold data-text-folded="Lees wat er in 0.2.0 zat" data-text-open="Minder tonen" hidden><span>Minder tonen</span>')
        ->and(panelVersion($panel, '0.1.0'))
        ->toContain('De eerste versie')
        ->toContain('<div class="uitgave-inhoud" id="made-cms-versie-0-1-0" hidden >')
        ->toContain('aria-expanded="false" aria-controls="made-cms-versie-0-1-0"')
        ->toContain('<span>Lees wat er in 0.1.0 zat</span>');
});

it('links to the page of every version, and asks MADE for help only with a help url', function (): void {
    $editor = Editor::factory()->withRoles(Role::Admin)->sawWhatsNew('0.1.0')->create();

    expect(whatsNewPanelOf(pagesScreenOf($editor)))
        ->toContain('<a href="/made-cms/whats-new">Alle versies bekijken</a>')
        ->not->toContain('Stuur MADE een bericht');

    config(['made-cms-package.mail.help_url' => 'https://made-foryou.nl/hulp']);

    expect(whatsNewPanelOf(pagesScreenOf($editor)))->toContain('<a href="https://made-foryou.nl/hulp">Stuur MADE een bericht</a>');
});

it('leaves the panel out of the page of what is new, which shows every version itself', function (): void {
    $html = (string) $this->actingAs(Editor::factory()->sawWhatsNew('0.1.0')->create(), 'made-cms')
        ->get('made-cms/whats-new')
        ->assertOk()
        ->getContent();

    expect(whatsNewPanelOf($html))->toBeNull()
        ->and($html)->not->toContain('data-whats-new-open');
});

it('speaks English when the launcher does', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);

    $panel = (string) whatsNewPanelOf(pagesScreenOf(Editor::factory()->withRoles(Role::Admin)->sawWhatsNew('0.1.0')->create()));

    expect($panel)
        ->toContain('<h2 id="made-cms-nieuw-titel">What’s new</h2>')
        ->toContain('aria-label="Close" data-whats-new-close')
        ->toContain('<span>Read what was in 0.1.0</span>')
        ->toContain('data-text-open="Show less"')
        ->toContain('See all versions');
});

it('keeps the links of the panel on a screen of the cms in the same tab, with the focus back on the title', function (): void {
    useReleaseNotes(['0.2.0' => releaseNote('2026-12-02', new: ['meta' => ['title' => 'Meta-overzicht', 'screen' => 'meta-tags']])]);
    runningPackage('v0.2.0');

    $panel = (string) whatsNewPanelOf(pagesScreenOf(Editor::factory()->withRoles(Role::Admin)->sawWhatsNew('0.1.0')->create()));

    expect($panel)
        ->toContain('data-return="made-cms-titel"')
        ->toContain('<a class="uitgave-link" href="/made-cms/meta-tags">Naar Meta-overzicht<svg')
        ->not->toContain('target="_blank"')
        ->not->toContain('Je wijzigingen blijven staan.');
});
