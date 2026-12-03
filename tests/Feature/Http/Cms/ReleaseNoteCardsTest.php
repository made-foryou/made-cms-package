<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\DescribeWhatsNew;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Http\Cms\ReleaseNoteCards;

beforeEach(function (): void {
    useReleaseNotes([
        '0.1.0' => releaseNote('2026-11-27', new: ['Bewerken op je site']),
        '0.2.0' => [...releaseNote('2026-12-02', new: ['Meta-overzicht']), 'announcement' => 'Vier nieuwe werklijsten.'],
        '0.2.1' => releaseNote('2026-12-09', fixed: ['Het menu bleef staan.']),
    ]);
    runningPackage('v0.2.1');
});

/**
 * @return array<string, bool>
 */
function openCards(Editor $editor): array
{
    $cards = ReleaseNoteCards::of(DescribeWhatsNew::run($editor), [], 'nl');

    return array_combine(array_column($cards, 'number'), array_column($cards, 'open'));
}

it('opens the version that runs and every version the editor did not see', function (): void {
    expect(openCards(Editor::factory()->sawWhatsNew('0.1.0')->create()))->toBe(['0.2.1' => true, '0.2.0' => true, '0.1.0' => false])
        ->and(openCards(Editor::factory()->sawWhatsNew('0.2.1')->create()))->toBe(['0.2.1' => true, '0.2.0' => false, '0.1.0' => false]);
});

it('announces the newest version the editor did not see with news, by its announcement', function (): void {
    expect(ReleaseNoteCards::announcement(DescribeWhatsNew::run(Editor::factory()->sawWhatsNew('0.1.0')->create())))
        ->toBe(['number' => '0.2.0', 'text' => 'Vier nieuwe werklijsten.']);
});

it('announces a version without an announcement by its lead', function (): void {
    useReleaseNotes(['0.2.0' => [...releaseNote('2026-12-02', new: ['Meta-overzicht']), 'announcement' => null]]);
    runningPackage('v0.2.0');

    expect(ReleaseNoteCards::announcement(DescribeWhatsNew::run(Editor::factory()->sawWhatsNew('0.1.0')->create())))
        ->toBe(['number' => '0.2.0', 'text' => 'Wat er in deze versie zit.']);
});

it('announces nothing without news', function (): void {
    expect(ReleaseNoteCards::announcement(DescribeWhatsNew::run(Editor::factory()->sawWhatsNew('0.2.0')->create())))->toBeNull();
});

it('says in the edit bar the version with news and its half sentence', function (): void {
    expect(ReleaseNoteCards::bar(DescribeWhatsNew::run(Editor::factory()->sawWhatsNew('0.1.0')->create())))
        ->toBe(['number' => '0.2.0', 'text' => 'Onder meer iets nieuws']);
});

it('says only that the cms was updated when a version has no half sentence for the bar', function (): void {
    useReleaseNotes(['0.2.0' => [...releaseNote('2026-12-02', new: ['Meta-overzicht']), 'bar' => null]]);
    runningPackage('v0.2.0');

    expect(ReleaseNoteCards::bar(DescribeWhatsNew::run(Editor::factory()->sawWhatsNew('0.1.0')->create())))
        ->toBe(['number' => '0.2.0', 'text' => null]);
});

it('says nothing in the edit bar without news', function (): void {
    expect(ReleaseNoteCards::bar(DescribeWhatsNew::run(Editor::factory()->sawWhatsNew('0.2.0')->create())))->toBeNull();
});
