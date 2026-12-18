<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function passwordChangedMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_18_000000_add_password_changed_at_and_sessions_valid_from_to_cms_editors_table.php';
}

it('adds when the password changed and from when sessions count, and takes them away again', function (): void {
    passwordChangedMigration()->down();

    expect(Schema::hasColumns('cms_editors', ['password_changed_at']))->toBeFalse()
        ->and(Schema::hasColumns('cms_editors', ['sessions_valid_from']))->toBeFalse();

    passwordChangedMigration()->up();

    $columns = collect(Schema::getColumns('cms_editors'))->keyBy('name');

    expect($columns['password_changed_at']['nullable'] ?? null)->toBeTrue()
        ->and($columns['sessions_valid_from']['nullable'] ?? null)->toBeTrue();
});

it('leaves an account that was there already without a date, so nobody is logged out by the update', function (): void {
    passwordChangedMigration()->down();
    $id = DB::table('cms_editors')->insertGetId(['name' => 'Redacteur', 'email' => 'redacteur@example.com', 'roles' => '["content-manager"]', 'password' => 'hash']);

    passwordChangedMigration()->up();

    $row = DB::table('cms_editors')->find($id);

    expect($row?->password_changed_at)->toBeNull()
        ->and($row?->sessions_valid_from)->toBeNull();
});

it('leaves a database that has the columns already as it is', function (): void {
    passwordChangedMigration()->up();

    expect(Schema::hasColumns('cms_editors', ['password_changed_at', 'sessions_valid_from']))->toBeTrue();
});
