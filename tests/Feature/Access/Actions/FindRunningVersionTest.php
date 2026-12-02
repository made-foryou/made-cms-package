<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\FindRunningVersion;

beforeEach(function (): void {
    useReleaseNotes([
        '0.1.0' => releaseNote('2026-11-27'),
        '0.2.0' => releaseNote('2026-12-02'),
        '0.3.0' => releaseNote('2027-01-12'),
    ]);
});

it('takes the version Composer installed when it has notes', function (): void {
    runningPackage('v0.2.0');

    expect(FindRunningVersion::run())->toBe('0.2.0');
});

it('takes the newest version with notes that does not come after the one installed', function (string $installed, string $counts): void {
    runningPackage($installed);

    expect(FindRunningVersion::run())->toBe($counts);
})->with([
    'a release without notes' => ['v0.2.1', '0.2.0'],
    'a pre-release of the next' => ['v0.3.0-beta.1', '0.2.0'],
    'a release after the newest notes' => ['v0.4.0', '0.3.0'],
]);

it('takes the newest version with notes for a branch or a version it cannot read', function (?string $installed): void {
    runningPackage($installed);

    expect(FindRunningVersion::run())->toBe('0.3.0');
})->with(['dev-main', 'dev-feat/208-versies-en-notities', null]);

it('has no version without notes, or for a version older than every note', function (): void {
    runningPackage('v0.0.9');

    expect(FindRunningVersion::run())->toBeNull();

    useReleaseNotes([]);
    runningPackage('v0.2.0');

    expect(FindRunningVersion::run())->toBeNull();
});
