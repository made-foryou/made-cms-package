<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Models\EmailChange;

function emailChangesMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_18_000200_create_cms_email_changes_table.php';
}

it('creates the table of the changes of an address and takes it away again', function (): void {
    $columns = [
        'editor_id', 'email', 'previous_email', 'code_hash', 'attempts', 'session_hash', 'expires_at', 'consumed_at',
        'confirmed_at', 'undo_hash', 'undo_expires_at', 'undone_at', 'created_at', 'updated_at',
    ];

    expect(Schema::hasColumns('cms_email_changes', $columns))->toBeTrue();

    emailChangesMigration()->down();

    expect(Schema::hasTable('cms_email_changes'))->toBeFalse();

    emailChangesMigration()->up();

    expect(Schema::hasColumns('cms_email_changes', $columns))->toBeTrue();
});

it('takes the changes of an editor along when the editor is deleted', function (): void {
    $editor = Editor::factory()->create();
    EmailChange::factory()->for($editor)->create();

    $editor->delete();

    expect(EmailChange::query()->count())->toBe(0);
});
