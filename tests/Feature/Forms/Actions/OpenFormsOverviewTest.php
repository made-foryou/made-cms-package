<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Forms\Actions\OpenFormsOverview;
use Made\CmsPackage\Forms\Data\ListedForm;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;
use Made\CmsPackage\Forms\Models\FormSetupKey;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Forms\Models\FormTally;

beforeEach(function (): void {
    config(['made-cms-package.forms.mail_to' => 'info@example.org']);
    $this->travelTo('2026-12-22 12:00:00');
});

/**
 * @param  list<ListedForm>  $forms
 * @return list<string>
 */
function formNames(array $forms): array
{
    return array_map(fn (ListedForm $form): string => $form->name, $forms);
}

it('is empty for a site without forms', function (): void {
    $overview = OpenFormsOverview::run();

    expect($overview->all())->toBe([])
        ->and($overview->receivedThisMonth)->toBe(0)
        ->and($overview->defaultAddress)->toBe('info@example.org');
});

it('puts the open form that got something last first, and the closed forms before the drafts', function (): void {
    $quiet = Form::factory()->open()->create(['name' => 'Aanmelden']);
    $older = Form::factory()->open()->create(['name' => 'Zaalhuur']);
    $latest = Form::factory()->open()->create(['name' => 'Contact']);
    Form::factory()->create(['name' => 'Concept B']);
    Form::factory()->create(['name' => 'Concept A']);
    Form::factory()->closed()->create(['name' => 'Kamp', 'closed_at' => '2026-09-01 10:00:00']);
    Form::factory()->closed()->create(['name' => 'Toernooi', 'closed_at' => '2026-11-01 10:00:00']);
    FormTally::factory()->for($older)->create(['last_at' => '2026-12-20 10:00:00']);
    FormTally::factory()->for($latest)->create(['last_at' => '2026-12-21 10:00:00']);

    $overview = OpenFormsOverview::run();

    expect(formNames($overview->open))->toBe(['Contact', 'Zaalhuur', 'Aanmelden'])
        ->and(formNames($overview->rest))->toBe(['Toernooi', 'Kamp', 'Concept A', 'Concept B'])
        ->and($overview->open[2]->lastAt)->toBeNull()
        ->and($quiet->id)->toBe($overview->open[2]->id);
});

it('says of a form what it holds, who made it, who gets what it takes and how much came in', function (): void {
    $editor = Editor::factory()->create();
    $form = Form::factory()->open()->mailingTo('training@example.org')->create(['name' => 'Proefles', 'created_by' => $editor->id]);
    FormField::factory()->for($form)->create(['kind' => FieldKind::Email, 'settings' => []]);
    FormField::factory()->for($form)->create();
    FormField::factory()->for($form)->create(['removed_at' => now()]);
    FormTally::factory()->for($form)->create(['day' => '2026-11-30', 'count' => 4, 'last_at' => '2026-11-30 08:00:00']);
    FormTally::factory()->for($form)->create(['day' => '2026-12-01', 'count' => 3, 'last_at' => '2026-12-01 09:30:00']);

    $overview = OpenFormsOverview::run();

    expect($overview->receivedThisMonth)->toBe(3)
        ->and($overview->editors())->toBe([$editor->id])
        ->and($overview->open[0])
        ->state->toBe(FormState::Open)
        ->fieldCount->toBe(2)
        ->createdBy->toBe($editor->id)
        ->fromCode->toBeFalse()
        ->recipient->toBe('training@example.org')
        ->confirms->toBeTrue()
        ->received->toBe(7)
        ->lastAt->toEqual(CarbonImmutable::parse('2026-12-01 09:30:00'))
        ->held->toBeNull();
});

it('says no confirmation goes out when the form asks for no e-mail address or does not confirm', function (): void {
    FormField::factory()->for(Form::factory()->open())->create();
    FormField::factory()->for(Form::factory()->open()->create(['confirms' => false]))->create(['kind' => FieldKind::Email, 'settings' => []]);

    expect(array_map(fn (ListedForm $form): bool => $form->confirms, OpenFormsOverview::run()->open))->toBe([false, false]);
});

it('knows a form the code of the site set up', function (): void {
    $form = Form::factory()->withKey('contact')->create();
    FormSetupKey::factory()->withKey('contact')->create(['form_id' => $form->id]);

    expect(OpenFormsOverview::run()->rest[0]->fromCode)->toBeTrue();
});

it('counts the forms that ask attention: mail that waits, and an open form without an address', function (): void {
    config(['made-cms-package.forms.mail_to' => 'info@']);
    $waiting = Form::factory()->open()->mailingTo('info@example.org')->create(['name' => 'A']);
    FormSubmission::factory()->for($waiting)->failed(MailFailure::Refused)->count(2)->create();
    Form::factory()->open()->create(['name' => 'B']);
    Form::factory()->create(['name' => 'C']);

    $overview = OpenFormsOverview::run();

    expect($overview->defaultAddress)->toBeNull()
        ->and(formNames($overview->withAttention()))->toBe(['A', 'B'])
        ->and($overview->open[0]->held?->count)->toBe(2)
        ->and($overview->open[0]->held?->lastFailure)->toBe(MailFailure::Refused);
});

it('finds one form among the others, whatever its state', function (): void {
    $open = Form::factory()->open()->create();
    $draft = Form::factory()->create(['name' => 'Zaalhuur']);

    $overview = OpenFormsOverview::run();

    expect($overview->find($draft->id)?->name)->toBe('Zaalhuur')
        ->and($overview->find($open->id)?->id)->toBe($open->id)
        ->and($overview->find(missingId()))->toBeNull();
});
