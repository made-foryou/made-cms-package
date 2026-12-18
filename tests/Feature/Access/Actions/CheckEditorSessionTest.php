<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\CheckEditorSession;
use Made\CmsPackage\Access\Data\EditorSessionCheck;
use Made\CmsPackage\Access\Models\Editor;

beforeEach(function (): void {
    $this->freezeTime();
});

it('lets every session count while the password never changed', function (?int $startedAt, bool $viaRemember): void {
    $editor = Editor::factory()->create();

    expect(CheckEditorSession::run(new EditorSessionCheck($editor, $startedAt, $viaRemember)))->toBeTrue();
})->with([
    'a session with its start' => [1_700_000_000, false],
    'a session from before the update, without its start' => [null, false],
    'a remembered login' => [null, true],
]);

it('ends a session that started before the password changed', function (): void {
    $editor = Editor::factory()->create(['sessions_valid_from' => now()]);

    expect(CheckEditorSession::run(new EditorSessionCheck($editor, now()->getTimestamp() - 1, false)))->toBeFalse()
        ->and(CheckEditorSession::run(new EditorSessionCheck($editor, now()->getTimestamp(), false)))->toBeTrue()
        ->and(CheckEditorSession::run(new EditorSessionCheck($editor, now()->getTimestamp() + 60, false)))->toBeTrue();
});

it('ends a session without its start once the password changed, but not a login remembered since', function (): void {
    $editor = Editor::factory()->create(['sessions_valid_from' => now()]);

    expect(CheckEditorSession::run(new EditorSessionCheck($editor, null, false)))->toBeFalse()
        ->and(CheckEditorSession::run(new EditorSessionCheck($editor, null, true)))->toBeTrue();
});
