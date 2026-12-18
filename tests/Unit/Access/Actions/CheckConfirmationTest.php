<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\CheckConfirmation;
use Made\CmsPackage\Access\Data\ConfirmationCheck;

beforeEach(function (): void {
    $this->freezeTime();
});

it('counts an editor as confirmed for fifteen minutes after logging in or confirming', function (int $secondsAgo, bool $confirmed): void {
    expect(CheckConfirmation::run(new ConfirmationCheck(now()->getTimestamp() - $secondsAgo)))->toBe($confirmed);
})->with([
    'just now' => [0, true],
    '14:59 ago' => [14 * 60 + 59, true],
    'exactly 15 minutes ago' => [15 * 60, true],
    '15:01 ago' => [15 * 60 + 1, false],
    'an hour ago' => [3600, false],
]);

it('asks to confirm when the browser never logged in with something typed or confirmed', function (): void {
    expect(CheckConfirmation::run(new ConfirmationCheck(null)))->toBeFalse();
});

it('takes the minutes from the config', function (): void {
    config()->set('made-cms-package.auth.confirm_minutes', 5);

    expect(CheckConfirmation::run(new ConfirmationCheck(now()->getTimestamp() - 5 * 60)))->toBeTrue()
        ->and(CheckConfirmation::run(new ConfirmationCheck(now()->getTimestamp() - 5 * 60 - 1)))->toBeFalse();
});
