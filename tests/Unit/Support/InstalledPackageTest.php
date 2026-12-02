<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Made\CmsPackage\Support\InstalledPackage;

it('reads a released version without its v', function (string $pretty, string $number): void {
    expect((new InstalledPackage($pretty))->number())->toBe($number);
})->with([
    'a tag with a v' => ['v0.2.0', '0.2.0'],
    'a tag without one' => ['0.2.0', '0.2.0'],
    'a capital V' => ['V1.4.2', '1.4.2'],
    'a pre-release' => ['v0.3.0-beta.1', '0.3.0-beta.1'],
]);

it('has no number for a branch or a version it cannot read', function (?string $pretty): void {
    expect((new InstalledPackage($pretty))->number())->toBeNull();
})->with([
    'the main branch' => ['dev-main'],
    'a feature branch' => ['dev-feat/208-versies-en-notities'],
    'a branch alias' => ['1.x-dev'],
    'two parts' => ['v0.2'],
    'nothing' => [null],
]);

it('reads the version Composer installed', function (): void {
    expect(InstalledPackage::fromComposer()->prettyVersion)->toBe(InstalledVersions::getPrettyVersion(InstalledPackage::NAME));
});

it('is bound once, so a test can put another version in its place', function (): void {
    expect(app(InstalledPackage::class))->toBe(app(InstalledPackage::class));

    runningPackage('v0.3.0');

    expect(app(InstalledPackage::class)->number())->toBe('0.3.0');
});
