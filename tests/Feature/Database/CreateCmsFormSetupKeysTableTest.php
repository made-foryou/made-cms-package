<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSetupKey;

function formSetupKeysMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_22_000000_create_cms_form_setup_keys_table.php';
}

it('creates the table of the keys the code of the site set up and takes it away again', function (): void {
    $columns = ['key', 'form_id', 'created_at', 'updated_at'];

    expect(Schema::getColumnListing('cms_form_setup_keys'))->toEqualCanonicalizing(['id', ...$columns]);

    formSetupKeysMigration()->down();

    expect(Schema::hasTable('cms_form_setup_keys'))->toBeFalse();

    formSetupKeysMigration()->up();

    expect(Schema::hasColumns('cms_form_setup_keys', $columns))->toBeTrue();
});

it('holds every key once', function (): void {
    FormSetupKey::factory()->withKey('contact')->create();

    expect(fn () => FormSetupKey::factory()->withKey('contact')->create())->toThrow(UniqueConstraintViolationException::class);
});

it('keeps the key when its form goes', function (): void {
    $form = Form::factory()->withKey('contact')->create();
    $setUp = FormSetupKey::factory()->for($form)->withKey('contact')->create();

    $form->delete();

    expect($setUp->fresh()?->only(['key', 'form_id']))->toBe(['key' => 'contact', 'form_id' => null]);
});
