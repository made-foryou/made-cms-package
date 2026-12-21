<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Forms\Actions\OpenForm;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Enums\OpenFormRefusal;
use Made\CmsPackage\Forms\Exceptions\FormCannotOpen;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

function openableForm(): Form
{
    $form = Form::factory()->mailingTo('info@example.org')->create();
    FormField::factory()->for($form)->create();

    return $form;
}

it('opens a draft, by the editor who opened it', function (): void {
    $editor = Editor::factory()->create();
    $form = openableForm();

    $opened = OpenForm::run($form, $editor->id);

    expect($opened->state)->toBe(FormState::Open)
        ->and($opened->updated_by)->toBe($editor->id)
        ->and($form->fresh()?->state)->toBe(FormState::Open);
});

it('opens a closed form again, and forgets when it closed', function (): void {
    $form = openableForm();
    $form->update(['state' => FormState::Closed, 'closed_at' => now()->subDay()]);

    $opened = OpenForm::run($form);

    expect($opened->state)->toBe(FormState::Open)
        ->and($opened->closed_at)->toBeNull();
});

it('leaves an open form as it is', function (): void {
    $form = openableForm();
    $form->update(['state' => FormState::Open, 'updated_by' => null]);
    $this->travelTo(CarbonImmutable::now()->addHour());

    $opened = OpenForm::run($form, Editor::factory()->create()->id);

    expect($opened->state)->toBe(FormState::Open)
        ->and($opened->updated_by)->toBeNull()
        ->and($opened->updated_at?->equalTo($form->updated_at))->toBeTrue();
});

it('decides from the form as it is now, not as it was read', function (): void {
    config(['made-cms-package.forms.mail_to' => null]);
    $form = openableForm();
    Form::query()->whereKey($form->id)->update(['mail_to' => null]);

    expect(fn () => OpenForm::run($form))->toThrow(fn (FormCannotOpen $refused) => expect($refused->refusals)->toBe([OpenFormRefusal::NoAddress]));
});

it('refuses a form that cannot open, says why and leaves it as it is', function (): void {
    config(['made-cms-package.forms.mail_to' => null]);
    $form = Form::factory()->create();

    try {
        OpenForm::run($form);
        $this->fail('The form opened.');
    } catch (FormCannotOpen $refused) {
        expect($refused->formId)->toBe($form->id)
            ->and($refused->refusals)->toBe([OpenFormRefusal::NoFields, OpenFormRefusal::NoAddress]);
    }

    expect($form->fresh()?->state)->toBe(FormState::Draft);
});
