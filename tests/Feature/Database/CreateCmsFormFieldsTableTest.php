<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

function formFieldsMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_21_000100_create_cms_form_fields_table.php';
}

it('creates the table of the fields of a form and takes it away again', function (): void {
    $columns = ['form_id', 'key', 'kind', 'label', 'help', 'required', 'settings', 'position', 'removed_at', 'created_at', 'updated_at'];

    expect(Schema::hasColumns('cms_form_fields', $columns))->toBeTrue();

    formFieldsMigration()->down();

    expect(Schema::hasTable('cms_form_fields'))->toBeFalse();

    formFieldsMigration()->up();

    expect(Schema::hasColumns('cms_form_fields', $columns))->toBeTrue();
});

it('holds a key once per form, and the same key in another form', function (): void {
    $contact = Form::factory()->create();
    FormField::factory()->for($contact)->withKey('naam')->create();
    FormField::factory()->for(Form::factory())->withKey('naam')->create();

    expect(fn () => FormField::factory()->for($contact)->withKey('naam')->removed()->create())
        ->toThrow(UniqueConstraintViolationException::class);
});

it('stores the settings of a field as given', function (): void {
    $field = FormField::factory()->create(['settings' => ['min' => 2, 'max' => 60, 'unit' => 'personen']]);

    expect($field->fresh()?->settings)->toBeStoredAs(['min' => 2, 'max' => 60, 'unit' => 'personen']);
});

it('takes the fields away with their form', function (): void {
    $form = Form::factory()->create();
    FormField::factory()->for($form)->count(2)->create();

    $form->delete();

    expect(FormField::query()->count())->toBe(0);
});
