<?php

declare(strict_types=1);

use Illuminate\Database\UniqueConstraintViolationException;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Forms\Actions\CreateForm;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Data\FormDefinition;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Exceptions\InvalidFormDefinition;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

it('makes a draft with its settings, by the editor who made it', function (): void {
    $editor = Editor::factory()->create();

    $form = CreateForm::run(new FormDefinition(
        name: ' Proefles aanvragen ',
        purpose: 'Om je proefles in te plannen.',
        mailTo: 'training@example.org',
        confirms: false,
        afterSending: AfterSending::Page,
        thanksMessage: 'Tot op de training!',
        thanksLinkId: null,
    ), $editor->id);

    expect($form->fresh()?->only(['key', 'name', 'state', 'purpose', 'mail_to', 'confirms', 'after_sending', 'thanks_message', 'closed_at', 'created_by', 'updated_by']))
        ->toEqual([
            'key' => 'proefles-aanvragen',
            'name' => 'Proefles aanvragen',
            'state' => FormState::Draft,
            'purpose' => 'Om je proefles in te plannen.',
            'mail_to' => 'training@example.org',
            'confirms' => false,
            'after_sending' => AfterSending::Page,
            'thanks_message' => 'Tot op de training!',
            'closed_at' => null,
            'created_by' => $editor->id,
            'updated_by' => $editor->id,
        ]);
});

it('makes a form from code without an editor', function (): void {
    $form = CreateForm::run(new FormDefinition('Contact'));

    expect($form->created_by)->toBeNull()
        ->and($form->updated_by)->toBeNull()
        ->and($form->fields()->count())->toBe(0);
});

it('puts the fields in the order given, each with a key from its label', function (): void {
    $form = CreateForm::run(new FormDefinition('Contact', fields: [
        new FieldDefinition(FieldKind::ShortText, 'Je naam', required: true),
        new FieldDefinition(FieldKind::Email, 'E-mailadres', help: 'We sturen je een bevestiging.', required: true),
        new FieldDefinition(FieldKind::Select, 'Onderwerp', settings: ['options' => ['Lid worden', 'Anders']]),
    ]));

    $fields = FormField::query()->ofForm($form->id)->inOrder()->get();

    expect($fields->map(fn (FormField $field): array => [$field->key, $field->kind, $field->label, $field->help, $field->required, $field->position, $field->removed_at])->all())
        ->toEqual([
            ['je-naam', FieldKind::ShortText, 'Je naam', null, true, 0, null],
            ['e-mailadres', FieldKind::Email, 'E-mailadres', 'We sturen je een bevestiging.', true, 1, null],
            ['onderwerp', FieldKind::Select, 'Onderwerp', null, false, 2, null],
        ])
        ->and($fields[2]->settings)->toBeStoredAs(['options' => ['Lid worden', 'Anders'], 'placeholder' => null]);
});

it('gives two fields with the same label a key of their own', function (): void {
    $form = CreateForm::run(new FormDefinition('Contact', fields: [
        new FieldDefinition(FieldKind::ShortText, 'Naam'),
        new FieldDefinition(FieldKind::ShortText, 'naam'),
        new FieldDefinition(FieldKind::ShortText, 'Naam!'),
    ]));

    expect(FormField::query()->ofForm($form->id)->inOrder()->pluck('key')->all())->toBe(['naam', 'naam-2', 'naam-3']);
});

it('gives a form the next free key when its own is taken', function (): void {
    Form::factory()->withKey('contact')->create();
    Form::factory()->withKey('contact-2')->create();

    expect(CreateForm::run(new FormDefinition('Contact'))->key)->toBe('contact-3');
});

it('makes a key of a name or label without letters or digits', function (): void {
    $form = CreateForm::run(new FormDefinition('???', fields: [new FieldDefinition(FieldKind::Checkbox, '✓')]));

    expect($form->key)->toBe('formulier')
        ->and(FormField::query()->ofForm($form->id)->keys())->toBe(['veld']);
});

it('cuts a long key short to fit, and keeps room for its number', function (): void {
    $name = str_repeat('aanmelden ', 10);
    Form::factory()->withKey(rtrim(substr(str_repeat('aanmelden-', 10), 0, 60), '-'))->create();

    $key = CreateForm::run(new FormDefinition(trim($name)))->key;

    expect(strlen($key))->toBeLessThanOrEqual(60)
        ->and($key)->toEndWith('-2');
});

it('refuses a definition it cannot take, and makes nothing', function (): void {
    expect(fn () => CreateForm::run(new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::Email, '')])))
        ->toThrow(fn (InvalidFormDefinition $invalid) => expect([$invalid->path, $invalid->error])->toBe(['fields.0.label', FormDefinitionError::LabelMissing]));

    expect(Form::query()->count())->toBe(0);
});

it('takes the key the code gives for the form and for its fields', function (): void {
    $form = CreateForm::run(new FormDefinition('Neem contact op', fields: [
        new FieldDefinition(FieldKind::ShortText, 'Naam'),
        new FieldDefinition(FieldKind::ShortText, 'Je naam', key: 'naam'),
        new FieldDefinition(FieldKind::Email, 'E-mailadres', key: 'email'),
    ]), key: 'contact');

    // A field without a key never takes one the code gives to a field after it.
    expect($form->key)->toBe('contact')
        ->and(FormField::query()->ofForm($form->id)->inOrder()->get()->map(fn (FormField $field): array => [$field->key, $field->label])->all())
        ->toBe([['naam-2', 'Naam'], ['naam', 'Je naam'], ['email', 'E-mailadres']]);
});

it('refuses the key the code gives when another form holds it, and makes nothing', function (): void {
    Form::factory()->withKey('contact')->create();

    expect(fn () => CreateForm::run(new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::Email, 'E-mail')]), key: 'contact'))
        ->toThrow(UniqueConstraintViolationException::class);

    expect(Form::query()->count())->toBe(1)
        ->and(FormField::query()->count())->toBe(0);
});

it('refuses a key for the form the CMS would never make', function (string $key): void {
    expect(fn () => CreateForm::run(new FormDefinition('Contact'), key: $key))
        ->toThrow(fn (InvalidFormDefinition $invalid) => expect([$invalid->path, $invalid->error])->toBe(['key', FormDefinitionError::KeyInvalid]));

    expect(Form::query()->count())->toBe(0);
})->with(['Contact', 'neem contact op', '', str_repeat('c', 61)]);
