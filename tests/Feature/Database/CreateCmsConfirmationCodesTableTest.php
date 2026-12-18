<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Access\Models\ConfirmationCode;
use Made\CmsPackage\Access\Models\Editor;

function confirmationCodesMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_18_000100_create_cms_confirmation_codes_table.php';
}

it('creates the table of the codes that confirm an editor and takes it away again', function (): void {
    $columns = ['editor_id', 'code_hash', 'session_hash', 'attempts', 'expires_at', 'consumed_at', 'created_at', 'updated_at'];

    expect(Schema::hasColumns('cms_confirmation_codes', $columns))->toBeTrue();

    confirmationCodesMigration()->down();

    expect(Schema::hasTable('cms_confirmation_codes'))->toBeFalse();

    confirmationCodesMigration()->up();

    expect(Schema::hasColumns('cms_confirmation_codes', $columns))->toBeTrue();
});

it('takes the codes of an editor along when the editor is deleted', function (): void {
    $editor = Editor::factory()->create();
    ConfirmationCode::factory()->for($editor)->create();

    $editor->delete();

    expect(ConfirmationCode::query()->count())->toBe(0);
});
