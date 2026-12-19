<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\RateNotFoundPath;
use Made\CmsPackage\Content\Data\NotFoundTally;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\AttentionSeverity;

it('weighs a dead door by whether Google knows it and how often people try it, and low when only bots come', function (string $path, array $hitsPerSource, AttentionSeverity $severity): void {
    expect(RateNotFoundPath::run(new NotFoundTally(PagePath::fromString($path), $hitsPerSource)))->toBe($severity);
})->with([
    'people who came from google' => ['/lid-worden-oud', ['google' => 9, 'internal' => 3, 'direct' => 2], AttentionSeverity::High],
    'one person from google' => ['/lid-worden-oud', ['google' => 1], AttentionSeverity::High],
    'googlebot fetches it' => ['/teams/merwestad-3', ['googlebot' => 2, 'direct' => 1], AttentionSeverity::High],
    'googlebot only' => ['/teams/merwestad-3', ['googlebot' => 1], AttentionSeverity::High],
    'ten people' => ['/teams/merwestad-3', ['direct' => 6, 'external' => 4], AttentionSeverity::High],
    'nine people' => ['/nieuws/2024/clubkampioenschappen', ['direct' => 5, 'internal' => 4], AttentionSeverity::Medium],
    'one person' => ['/contact.html', ['search_engine' => 1], AttentionSeverity::Medium],
    'bots only' => ['/oude-feed', ['bot' => 31], AttentionSeverity::Low],
    'bots do not make ten people' => ['/contact.html', ['direct' => 3, 'bot' => 40], AttentionSeverity::Medium],
    'nothing counted' => ['/stil', [], AttentionSeverity::Low],
    'an address bots look for, noted before the update, by who comes' => ['/wp-login.php', ['google' => 2, 'direct' => 12], AttentionSeverity::High],
    'an address bots look for that a person tries' => ['/wp-admin', ['direct' => 1, 'bot' => 31], AttentionSeverity::Medium],
]);

it('starts its window of 30 days at the start of the 29th day before today', function (): void {
    expect(RateNotFoundPath::since(CarbonImmutable::parse('2026-11-28 10:00:00'))->toDateTimeString())->toBe('2026-10-30 00:00:00');
});
