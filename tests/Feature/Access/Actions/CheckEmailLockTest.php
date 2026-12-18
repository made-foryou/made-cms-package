<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\CheckEmailLock;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;

it('leaves the address free without a change the old address can still undo', function (string $state): void {
    $editor = Editor::factory()->create();
    $factory = EmailChange::factory();

    if ($state !== 'none') {
        ($state === 'waiting' ? $factory : $factory->confirmed()->{$state}())->create(['editor_id' => $editor->id]);
    }

    expect(CheckEmailLock::run($editor))->toBeNull();
})->with(['none' => ['none'], 'waiting for its code' => ['waiting'], 'expired' => ['linkExpired'], 'undone' => ['undone']]);

it('holds the address until the link of the last change expires', function (): void {
    $this->freezeTime();
    $editor = Editor::factory()->create();
    EmailChange::factory()->confirmed()->create(['editor_id' => $editor->id, 'undo_expires_at' => now()->addHours(2)]);
    EmailChange::factory()->confirmed()->create(['editor_id' => Editor::factory(), 'undo_expires_at' => now()->addHours(20)]);

    expect(CheckEmailLock::run($editor)?->getTimestamp())->toBe(now()->addHours(2)->getTimestamp());
});
