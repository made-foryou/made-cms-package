<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Actions\MarkWhatsNewSeen;
use Made\CmsPackage\Access\Models\Editor;

beforeEach(function (): void {
    useReleaseNotes(['0.2.0' => releaseNote('2026-12-02'), '0.3.0' => releaseNote('2027-01-12', new: ['Wat is er nieuw'])]);
    runningPackage('v0.3.0');
});

it('notes that the editor saw the version that runs', function (?string $seen): void {
    $editor = Editor::factory()->state(['whats_new_seen' => $seen])->create();

    MarkWhatsNewSeen::run($editor);

    expect($editor->whats_new_seen)->toBe('0.3.0')
        ->and($editor->fresh()?->whats_new_seen)->toBe('0.3.0');
})->with(['an account from before' => [null], 'an older version' => ['0.2.0']]);

it('never takes the editor back to a lower version', function (): void {
    $editor = Editor::factory()->sawWhatsNew('0.4.0')->create();

    MarkWhatsNewSeen::run($editor);

    expect($editor->fresh()?->whats_new_seen)->toBe('0.4.0');
});

it('leaves the moment the account was changed as it is', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00:00'));
    $editor = Editor::factory()->create();
    $this->travelTo(CarbonImmutable::parse('2027-01-14 08:12:00'));

    MarkWhatsNewSeen::run($editor);

    expect($editor->fresh()?->updated_at?->toDateTimeString())->toBe('2026-12-01 10:00:00');
});

it('notes nothing without notes', function (): void {
    useReleaseNotes([]);
    $editor = Editor::factory()->create();

    MarkWhatsNewSeen::run($editor);

    expect($editor->fresh()?->whats_new_seen)->toBeNull();
});
