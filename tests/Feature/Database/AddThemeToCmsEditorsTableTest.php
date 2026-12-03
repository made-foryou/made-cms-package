<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function themeMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_03_000200_add_theme_to_cms_editors_table.php';
}

it('adds the theme of an editor and takes it away again', function (): void {
    themeMigration()->down();

    expect(Schema::hasColumn('cms_editors', 'theme'))->toBeFalse();

    themeMigration()->up();

    $columns = collect(Schema::getColumns('cms_editors'))->keyBy('name');

    expect($columns['theme']['nullable'] ?? null)->toBeFalse();
});

it('gives an account that was there already the theme of its computer', function (): void {
    themeMigration()->down();
    $id = DB::table('cms_editors')->insertGetId(['name' => 'Redacteur', 'email' => 'redacteur@example.com', 'roles' => '["content-manager"]']);

    themeMigration()->up();

    expect(DB::table('cms_editors')->find($id)?->theme)->toBe('system');
});

it('leaves a database that has the column already as it is', function (): void {
    themeMigration()->up();

    expect(Schema::hasColumn('cms_editors', 'theme'))->toBeTrue();
});
