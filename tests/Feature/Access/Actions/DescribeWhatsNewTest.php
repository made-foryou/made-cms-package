<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Actions\DescribeWhatsNew;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\SiteVersion;
use Made\CmsPackage\Support\ReleaseNote;
use Made\CmsPackage\Support\ReleaseNotes;

beforeEach(function (): void {
    useReleaseNotes([
        '0.1.0' => releaseNote('2026-11-27', new: ['Bewerken op je site']),
        '0.2.0' => releaseNote('2026-12-02', new: ['Meta-overzicht'], improved: ['Een link volgt zijn pagina.']),
        '0.2.1' => releaseNote('2026-12-09', fixed: ['Het menu bleef staan.']),
        '0.3.0' => releaseNote('2027-01-12', new: ['Wat is er nieuw']),
    ]);
    runningPackage('v0.3.0');
});

/**
 * @return list<string>
 */
function describedVersions(Editor $editor): array
{
    return array_map(fn (ReleaseNote $note): string => $note->version, DescribeWhatsNew::run($editor)->versions);
}

it('tells the version that runs, since when, and every version up to it, the newest first', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-14 08:12:00'));
    runningPackage('v0.2.1');

    $whatsNew = DescribeWhatsNew::run(Editor::factory()->create());

    expect($whatsNew->version)->toBe('0.2.1')
        ->and($whatsNew->since?->toDateTimeString())->toBe('2027-01-14 08:12:00')
        ->and(array_map(fn (ReleaseNote $note): string => $note->version, $whatsNew->versions))->toBe(['0.2.1', '0.2.0', '0.1.0']);
});

it('says when this site first ran the version, not the day of its release', function (): void {
    SiteVersion::factory()->create(['version' => '0.3.0', 'first_ran_at' => CarbonImmutable::parse('2027-02-03 07:45:00')]);

    expect(DescribeWhatsNew::run(Editor::factory()->create())->since?->toDateTimeString())->toBe('2027-02-03 07:45:00');
});

it('announces a version with something new the editor did not see', function (): void {
    $whatsNew = DescribeWhatsNew::run(Editor::factory()->sawWhatsNew('0.2.1')->create());

    expect($whatsNew->unseen)->toBe(['0.3.0'])
        ->and($whatsNew->news?->version)->toBe('0.3.0');
});

it('has no news for an editor who saw the version that runs', function (): void {
    $whatsNew = DescribeWhatsNew::run(Editor::factory()->sawWhatsNew('0.3.0')->create());

    expect($whatsNew->unseen)->toBe([])
        ->and($whatsNew->news)->toBeNull()
        ->and(describedVersions(Editor::factory()->sawWhatsNew('0.3.0')->create()))->toBe(['0.3.0', '0.2.1', '0.2.0', '0.1.0']);
});

it('announces nothing for a version that only fixes', function (): void {
    runningPackage('v0.2.1');

    $whatsNew = DescribeWhatsNew::run(Editor::factory()->sawWhatsNew('0.2.0')->create());

    expect($whatsNew->unseen)->toBe(['0.2.1'])
        ->and($whatsNew->news)->toBeNull();
});

it('counts an account from before Wat is er nieuw as having seen 0.2.0', function (): void {
    $whatsNew = DescribeWhatsNew::run(Editor::factory()->create());

    expect($whatsNew->unseen)->toBe(['0.2.1', '0.3.0'])
        ->and($whatsNew->news?->version)->toBe('0.3.0');
});

it('tells every version the editor missed when the site skipped one', function (): void {
    useReleaseNotes([
        '0.2.0' => releaseNote('2026-12-02', new: ['Meta-overzicht']),
        '0.3.0' => releaseNote('2027-01-12', new: ['Wat is er nieuw']),
        '0.4.0' => releaseNote('2027-02-20', fixed: ['Een reparatie']),
    ]);
    runningPackage('v0.4.0');

    $whatsNew = DescribeWhatsNew::run(Editor::factory()->sawWhatsNew('0.2.0')->create());

    expect($whatsNew->unseen)->toBe(['0.3.0', '0.4.0'])
        ->and($whatsNew->news?->version)->toBe('0.3.0');
});

it('announces the newest version the editor missed that has news', function (): void {
    useReleaseNotes([
        '0.2.0' => releaseNote('2026-12-02', new: ['Meta-overzicht']),
        '0.3.0' => releaseNote('2027-01-12', new: ['Wat is er nieuw']),
        '0.4.0' => releaseNote('2027-02-20', improved: ['Sneller zoeken.']),
        '0.4.1' => releaseNote('2027-03-02', fixed: ['Een reparatie']),
    ]);
    runningPackage('v0.4.1');

    expect(DescribeWhatsNew::run(Editor::factory()->sawWhatsNew('0.2.0')->create())->news?->version)->toBe('0.4.0');
});

it('counts a version that is improved only as news', function (): void {
    useReleaseNotes(['0.2.0' => releaseNote('2026-12-02'), '0.3.0' => releaseNote('2027-01-12', improved: ['Sneller zoeken.'])]);

    expect(DescribeWhatsNew::run(Editor::factory()->create())->news?->version)->toBe('0.3.0');
});

it('leaves out the notes of a version after the one that runs', function (): void {
    runningPackage('v0.2.0');

    expect(describedVersions(Editor::factory()->create()))->toBe(['0.2.0', '0.1.0']);
});

it('reads the notes in the language of the launcher', function (): void {
    app()->instance(ReleaseNotes::class, new ReleaseNotes);
    runningPackage('v0.2.0');
    config(['made-cms-package.launcher.locale' => 'en']);

    $english = require dirname(__DIR__, 4).'/lang/en/releases.php';

    expect(DescribeWhatsNew::run(Editor::factory()->create())->versions[0]->title)->toBe($english['0.2.0']['title']);
});

it('has nothing to tell and writes nothing without notes', function (): void {
    useReleaseNotes([]);

    $whatsNew = DescribeWhatsNew::run(Editor::factory()->create());

    expect([$whatsNew->version, $whatsNew->since, $whatsNew->versions, $whatsNew->unseen, $whatsNew->news])->toBe([null, null, [], [], null])
        ->and(SiteVersion::query()->count())->toBe(0);
});
