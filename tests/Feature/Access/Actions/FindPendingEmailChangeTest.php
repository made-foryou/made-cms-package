<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\FindPendingEmailChange;
use Made\CmsPackage\Access\Data\EmailChangeLookup;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Database\Factories\Access\EmailChangeFactory;

it('gives the address this browser waits for a code of', function (): void {
    $editor = Editor::factory()->create();
    EmailChange::factory()->create(['editor_id' => $editor->id, 'email' => 'eerste@example.org', 'created_at' => now()->subMinute()]);
    EmailChange::factory()->create(['editor_id' => $editor->id, 'email' => 'tweede@example.org']);

    expect(FindPendingEmailChange::run(new EmailChangeLookup($editor->id, EmailChangeFactory::BINDING)))->toBe('tweede@example.org');
});

it('gives nothing to another browser, another editor or for a code that no longer works', function (string $state, string $binding, bool $sameEditor): void {
    $editor = Editor::factory()->create();
    $factory = EmailChange::factory();
    ($state === 'waiting' ? $factory : $factory->{$state}())->create(['editor_id' => $sameEditor ? $editor->id : Editor::factory()]);

    expect(FindPendingEmailChange::run(new EmailChangeLookup($editor->id, $binding)))->toBeNull();
})->with([
    'another browser' => ['waiting', 'een-andere-browser', true],
    'another editor' => ['waiting', EmailChangeFactory::BINDING, false],
    'expired' => ['expired', EmailChangeFactory::BINDING, true],
    'used' => ['consumed', EmailChangeFactory::BINDING, true],
]);
