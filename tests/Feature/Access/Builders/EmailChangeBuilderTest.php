<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Builders\EmailChangeBuilder;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;
use Made\CmsPackage\Database\Factories\Access\EmailChangeFactory;

it('uses the custom builder for queries of changes of an address', function (): void {
    expect(EmailChange::query())->toBeInstanceOf(EmailChangeBuilder::class);
});

it('only counts a change as pending while its code is neither expired nor used', function (): void {
    $pending = EmailChange::factory()->create();
    EmailChange::factory()->expired()->create();
    EmailChange::factory()->consumed()->create();
    EmailChange::factory()->confirmed()->create();

    expect(EmailChange::query()->pending()->orderBy('id')->pluck('id')->all())->toBe([$pending->id]);
});

it('treats a code expiring exactly now as no longer pending', function (): void {
    $this->freezeTime();

    EmailChange::factory()->create(['expires_at' => now()]);

    expect(EmailChange::query()->pending()->exists())->toBeFalse();
});

it('finds the changes of one editor asked for in one browser', function (): void {
    $editor = Editor::factory()->create();
    $mine = EmailChange::factory()->for($editor)->create();
    EmailChange::factory()->for($editor)->create(['session_hash' => hash('sha256', 'another-browser')]);
    EmailChange::factory()->create();

    $found = EmailChange::query()->ofEditor($editor->id)->boundTo(EmailChangeFactory::BINDING)->orderBy('id')->pluck('id')->all();

    expect($found)->toBe([$mine->id]);
});

it('leaves out changes that used up their attempts and puts the newest first', function (): void {
    $older = EmailChange::factory()->create();
    $newer = EmailChange::factory()->create();
    EmailChange::factory()->create(['attempts' => 5]);

    expect(EmailChange::query()->withAttemptsBelow(5)->latestFirst()->pluck('id')->all())->toBe([$newer->id, $older->id]);
});

it('can undo a confirmed change only once and only until its link expires', function (): void {
    $this->freezeTime();

    $undoable = EmailChange::factory()->confirmed()->create();
    EmailChange::factory()->confirmed()->undone()->create();
    EmailChange::factory()->confirmed()->create(['undo_expires_at' => now()]);
    EmailChange::factory()->create();

    expect(EmailChange::query()->undoable()->orderBy('id')->pluck('id')->all())->toBe([$undoable->id]);
});

it('finds a change by the token of its link, never by the hash itself', function (): void {
    $change = EmailChange::factory()->confirmed()->create();

    expect(EmailChange::query()->forUndoLink(EmailChangeFactory::UNDO_TOKEN)->value('id'))->toBe($change->id)
        ->and(EmailChange::query()->forUndoLink(hash('sha256', EmailChangeFactory::UNDO_TOKEN))->exists())->toBeFalse();
});

it('reserves the old address of a change that can still be undone, typed in any case', function (): void {
    EmailChange::factory()->confirmed()->create(['previous_email' => 'old@example.org']);
    EmailChange::factory()->confirmed()->undone()->create(['previous_email' => 'undone@example.org']);
    EmailChange::factory()->create(['previous_email' => 'pending@example.org']);

    expect(EmailChange::query()->reserving(' Old@Example.org ')->exists())->toBeTrue()
        ->and(EmailChange::query()->reserving('undone@example.org')->exists())->toBeFalse()
        ->and(EmailChange::query()->reserving('pending@example.org')->exists())->toBeFalse();
});
