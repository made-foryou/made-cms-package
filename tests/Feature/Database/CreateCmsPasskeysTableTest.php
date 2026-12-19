<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Access\Models\Passkey;

function passkeysMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_19_000000_create_cms_passkeys_table.php';
}

it('creates the table of the passkeys and takes it away again', function (): void {
    $columns = ['editor_id', 'credential_id', 'credential_hash', 'record', 'name', 'last_used_at', 'created_at', 'updated_at'];

    expect(Schema::hasColumns('cms_passkeys', $columns))->toBeTrue();

    passkeysMigration()->down();

    expect(Schema::hasTable('cms_passkeys'))->toBeFalse();

    passkeysMigration()->up();

    expect(Schema::hasColumns('cms_passkeys', $columns))->toBeTrue();
});

it('holds every passkey once', function (): void {
    $passkey = Passkey::factory()->create();

    expect(fn () => Passkey::factory()->create(['credential_id' => $passkey->credential_id, 'credential_hash' => $passkey->credential_hash]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('holds the longest id a passkey may have', function (): void {
    $id = str_repeat('A', 1364);

    $passkey = Passkey::factory()->create(['credential_id' => $id, 'credential_hash' => hash('sha256', $id)]);

    expect($passkey->fresh()?->credential_id)->toBe($id);
});
