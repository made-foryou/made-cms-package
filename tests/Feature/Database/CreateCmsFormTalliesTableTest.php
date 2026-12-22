<?php

declare(strict_types=1);

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormTally;

it('creates the table of the counts of the forms and takes it away again', function (): void {
    $migration = require __DIR__.'/../../../database/migrations/2026_12_22_000100_create_cms_form_tallies_table.php';
    $columns = ['form_id', 'day', 'outcome', 'count', 'last_at'];

    expect(Schema::hasColumns('cms_form_tallies', $columns))->toBeTrue();

    $migration->down();
    expect(Schema::hasTable('cms_form_tallies'))->toBeFalse();

    $migration->up();
    expect(Schema::hasColumns('cms_form_tallies', $columns))->toBeTrue();
});

it('holds one count per form, day and outcome', function (): void {
    $form = Form::factory()->create();
    FormTally::factory()->for($form)->create(['day' => '2026-12-22']);
    FormTally::factory()->for($form)->create(['day' => '2026-12-23']);

    expect(fn () => FormTally::factory()->for($form)->create(['day' => '2026-12-22']))->toThrow(UniqueConstraintViolationException::class);
});
