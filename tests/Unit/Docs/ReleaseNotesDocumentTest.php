<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Support\ReleaseNotes;

/**
 * The versions CHANGELOG.md says were released, with their day: "## [v0.2.0](…) - 2026-12-02". Unreleased has none.
 *
 * @return array<string, string>
 */
function releasedVersions(): array
{
    $changelog = (string) file_get_contents(dirname(__DIR__, 3).'/CHANGELOG.md');
    preg_match_all('/^## \[v(\d+\.\d+\.\d+)\]\(.*\) - (\d{4}-\d{2}-\d{2})$/m', $changelog, $matches);

    return array_combine($matches[1], $matches[2]);
}

/**
 * The notes for editors as the package ships them, by version.
 *
 * @return array<string, array<string, mixed>>
 */
function shippedReleaseNotes(string $locale): array
{
    return require dirname(__DIR__, 3)."/lang/{$locale}/releases.php";
}

it('reads the released versions from the changelog', function (): void {
    expect(releasedVersions())->toMatchArray(['0.2.0' => '2026-12-02', '0.1.0' => '2026-11-27']);
});

it('has notes for editors of every released version, on the day of its release', function (string $locale): void {
    $notes = shippedReleaseNotes($locale);

    foreach (releasedVersions() as $version => $day) {
        expect($notes)->toHaveKey($version)
            ->and($notes[$version]['date'] ?? null)->toBe($day, "The notes of {$version} in {$locale} give another day than the changelog.");
    }
})->with(['nl', 'en']);

it('links an item only to a screen the CMS has', function (string $locale): void {
    foreach (shippedReleaseNotes($locale) as $version => $note) {
        foreach ((array) ($note['new'] ?? []) as $key => $item) {
            $screen = is_array($item) ? ($item['screen'] ?? null) : null;

            expect($screen === null || (is_string($screen) && Screen::tryFrom($screen) instanceof Screen))
                ->toBeTrue("The item {$key} of {$version} in {$locale} names a screen the CMS does not have.");
        }
    }
})->with(['nl', 'en']);

it('announces a version with something new or improved on Start and in the edit bar', function (string $locale): void {
    foreach (shippedReleaseNotes($locale) as $version => $note) {
        if (($note['new'] ?? []) === [] && ($note['improved'] ?? []) === []) {
            continue;
        }

        expect($note['announcement'] ?? null)->toBeString()->not->toBe('', "The notes of {$version} in {$locale} have no announcement.")
            ->and($note['bar'] ?? null)->toBeString()->not->toBe('', "The notes of {$version} in {$locale} have no line for the edit bar.");
    }
})->with(['nl', 'en']);

it('ships notes the CMS reads whole', function (string $locale): void {
    $notes = shippedReleaseNotes($locale);

    expect(app(ReleaseNotes::class)->for($locale))->toHaveCount(count($notes));
})->with(['nl', 'en']);
