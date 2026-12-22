<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSubmission;

function formSubmissionsMigration(): Migration
{
    return require __DIR__.'/../../../database/migrations/2026_12_21_000200_create_cms_form_submissions_table.php';
}

it('creates the table of the submissions of a form and takes it away again', function (): void {
    $columns = [
        'form_id', 'answers', 'sent_from', 'attempts', 'last_attempt_at', 'last_failure', 'next_attempt_at',
        'claimed_until', 'created_at', 'updated_at',
    ];

    // A row lives only until its mail is out, so it keeps no address or moment of a mail that got out.
    expect(Schema::getColumnListing('cms_form_submissions'))->toEqualCanonicalizing(['id', ...$columns]);

    formSubmissionsMigration()->down();

    expect(Schema::hasTable('cms_form_submissions'))->toBeFalse();

    formSubmissionsMigration()->up();

    expect(Schema::hasColumns('cms_form_submissions', $columns))->toBeTrue();
});

it('stores the answers by the key of their field as given', function (): void {
    $submission = FormSubmission::factory()->create(['answers' => ['naam' => 'R. Bakker', 'keuzes' => ['Zaalhuur', 'Lid worden'], 'akkoord' => true, 'leeg' => null]]);

    expect($submission->fresh()?->answers)->toBeStoredAs(['naam' => 'R. Bakker', 'keuzes' => ['Zaalhuur', 'Lid worden'], 'akkoord' => true, 'leeg' => null]);
});

it('reads why the last attempt failed as a reason of its own', function (): void {
    $submission = FormSubmission::factory()->failed(MailFailure::Refused)->create();

    expect($submission->fresh()?->last_failure)->toBe(MailFailure::Refused)
        ->and($submission->fresh()?->attempts)->toBe(1);
});

it('takes the submissions away with their form', function (): void {
    $form = Form::factory()->create();
    FormSubmission::factory()->for($form)->count(2)->create();

    $form->delete();

    expect(FormSubmission::query()->count())->toBe(0);
});
