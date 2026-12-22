<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Models\Form;

function formsMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_21_000000_create_cms_forms_table.php';
}

it('creates the table of the forms and takes it away again', function (): void {
    $columns = [
        'key', 'name', 'state', 'purpose', 'mail_to', 'confirms', 'after_sending', 'thanks_message', 'thanks_link_id',
        'closed_at', 'created_by', 'updated_by', 'created_at', 'updated_at',
    ];

    expect(Schema::hasColumns('cms_forms', $columns))->toBeTrue();

    // The fields, the submissions, the keys the code set up and the counts hang on the forms, so they go first and come back last.
    $fields = require __DIR__.'/../../../database/migrations/2026_12_21_000100_create_cms_form_fields_table.php';
    $submissions = require __DIR__.'/../../../database/migrations/2026_12_21_000200_create_cms_form_submissions_table.php';
    $setupKeys = require __DIR__.'/../../../database/migrations/2026_12_22_000000_create_cms_form_setup_keys_table.php';
    $tallies = require __DIR__.'/../../../database/migrations/2026_12_22_000100_create_cms_form_tallies_table.php';

    $tallies->down();
    $setupKeys->down();
    $submissions->down();
    $fields->down();
    formsMigration()->down();

    expect(Schema::hasTable('cms_forms'))->toBeFalse();

    formsMigration()->up();
    $fields->up();
    $submissions->up();
    $setupKeys->up();
    $tallies->up();

    expect(Schema::hasColumns('cms_forms', $columns))->toBeTrue();
});

it('holds every key once', function (): void {
    Form::factory()->withKey('contact')->create();

    expect(fn () => Form::factory()->withKey('contact')->create())->toThrow(UniqueConstraintViolationException::class);
});

it('starts a form as a draft that confirms and thanks with a message', function (): void {
    $form = Form::query()->create(['key' => 'contact', 'name' => 'Contact', 'state' => 'draft']);

    expect($form->fresh()?->only(['confirms', 'after_sending', 'thanks_message', 'mail_to', 'closed_at']))->toEqual([
        'confirms' => true,
        'after_sending' => AfterSending::Message,
        'thanks_message' => null,
        'mail_to' => null,
        'closed_at' => null,
    ]);
});

it('keeps a form when its editor or its thank-you page goes', function (): void {
    $editor = Editor::factory()->create();
    $link = Link::factory()->create();
    $form = Form::factory()->create(['created_by' => $editor->id, 'updated_by' => $editor->id, 'thanks_link_id' => $link->id]);

    $editor->delete();
    $link->delete();

    expect($form->fresh()?->only(['created_by', 'updated_by', 'thanks_link_id']))
        ->toBe(['created_by' => null, 'updated_by' => null, 'thanks_link_id' => null]);
});
