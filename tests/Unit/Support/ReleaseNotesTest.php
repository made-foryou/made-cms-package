<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Support\ReleaseNote;
use Made\CmsPackage\Support\ReleaseNoteItem;
use Made\CmsPackage\Support\ReleaseNotes;

/**
 * @return list<string>
 */
function noteVersions(ReleaseNotes $notes): array
{
    return array_map(fn (ReleaseNote $note): string => $note->version, $notes->for('nl'));
}

it('reads a version with everything it tells', function (): void {
    config(['app.timezone' => 'Europe/Amsterdam']);

    $notes = new ReleaseNotes(['0.2.0' => [
        'date' => '2026-12-02',
        'title' => 'Je site wordt beter gevonden',
        'lead' => 'Het CMS doet het zware werk.',
        'announcement' => 'Vier nieuwe werklijsten.',
        'bar' => 'Onder meer het Meta-overzicht',
        'new' => [
            'meta' => ['title' => 'Meta-overzicht', 'text' => 'Elke pagina op een rij.', 'screen' => 'meta-tags'],
            'card' => ['title' => 'De kaart Links', 'text' => 'Op het scherm van een pagina.'],
        ],
        'improved' => ['redirect' => 'Een pagina die verhuist, stuurt door.'],
        'fixed' => ['menu' => 'Het menu bleef staan.'],
    ]]);

    expect($notes->for('nl'))->toEqual([new ReleaseNote(
        version: '0.2.0',
        date: CarbonImmutable::parse('2026-12-02 00:00', 'Europe/Amsterdam'),
        title: 'Je site wordt beter gevonden',
        lead: 'Het CMS doet het zware werk.',
        announcement: 'Vier nieuwe werklijsten.',
        bar: 'Onder meer het Meta-overzicht',
        new: [
            new ReleaseNoteItem('Meta-overzicht', 'Elke pagina op een rij.', 'meta-tags'),
            new ReleaseNoteItem('De kaart Links', 'Op het scherm van een pagina.', null),
        ],
        improved: ['Een pagina die verhuist, stuurt door.'],
        fixed: ['Het menu bleef staan.'],
    )]);
});

it('reads a version with only a date and a title', function (): void {
    $note = (new ReleaseNotes(['0.2.1' => ['date' => '2026-12-09', 'title' => 'Kleine reparaties']]))->for('nl')[0];

    expect([$note->lead, $note->announcement, $note->bar, $note->new, $note->improved, $note->fixed])->toBe(['', null, null, [], [], []]);
});

it('puts the newest version first, whatever the order of the file', function (): void {
    $notes = new ReleaseNotes([
        '0.2.0' => ['date' => '2026-12-02', 'title' => 'Vindbaarheid'],
        '0.10.0' => ['date' => '2027-03-01', 'title' => 'Tien'],
        '0.1.0' => ['date' => '2026-11-27', 'title' => 'De eerste versie'],
        '0.9.1' => ['date' => '2027-02-01', 'title' => 'Negen'],
    ]);

    expect(noteVersions($notes))->toBe(['0.10.0', '0.9.1', '0.2.0', '0.1.0']);
});

it('passes by what it cannot read and reads the rest', function (): void {
    $notes = new ReleaseNotes([
        'next' => ['date' => '2026-12-02', 'title' => 'Geen versie'],
        '0.3' => ['date' => '2026-12-02', 'title' => 'Twee delen'],
        '0.4.0-beta.1' => ['date' => '2026-12-02', 'title' => 'Een voorproef'],
        '0.5.0' => ['date' => '2026-12-02'],
        '0.6.0' => ['date' => '2 december', 'title' => 'Een datum in woorden'],
        '0.7.0' => 'Alleen tekst',
        '0.2.0' => [
            'date' => '2026-12-02',
            'title' => 'Vindbaarheid',
            'lead' => ['geen tekst'],
            'announcement' => '',
            'new' => ['blank' => ['text' => 'Zonder titel'], 'text' => 'Alleen tekst', 'screen' => ['title' => 'Scherm', 'screen' => 7], 'ok' => ['title' => 'Alt-teksten']],
            'improved' => ['', 'Beter', 3],
            'fixed' => 'Geen lijst',
        ],
    ]);

    $note = $notes->for('nl')[0];

    expect(noteVersions($notes))->toBe(['0.2.0'])
        ->and([$note->lead, $note->announcement, $note->improved, $note->fixed])->toBe(['', null, ['Beter'], []])
        ->and($note->new)->toEqual([new ReleaseNoteItem('Scherm', '', null), new ReleaseNoteItem('Alt-teksten', '', null)]);
});

it('reads the notes of the package in the language asked', function (): void {
    $notes = app(ReleaseNotes::class);

    expect($notes->for('nl'))->not->toBeEmpty()
        ->and(array_map(fn (ReleaseNote $note): string => $note->version, $notes->for('en')))
        ->toBe(array_map(fn (ReleaseNote $note): string => $note->version, $notes->for('nl')))
        ->and($notes->for('en')[0]->title)->not->toBe($notes->for('nl')[0]->title);
});

it('has nothing to tell without notes', function (): void {
    expect((new ReleaseNotes([]))->for('nl'))->toBe([]);
});

it('is bound once, so a test can put other notes in its place', function (): void {
    expect(app(ReleaseNotes::class))->toBe(app(ReleaseNotes::class));

    useReleaseNotes(['0.3.0' => releaseNote('2027-01-12')]);

    expect(noteVersions(app(ReleaseNotes::class)))->toBe(['0.3.0']);
});
