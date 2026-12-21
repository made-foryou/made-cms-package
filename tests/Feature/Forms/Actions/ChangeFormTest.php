<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Forms\Actions\ChangeForm;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Data\FormDefinition;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Enums\OpenFormRefusal;
use Made\CmsPackage\Forms\Exceptions\FormCannotOpen;
use Made\CmsPackage\Forms\Exceptions\InvalidFormDefinition;
use Made\CmsPackage\Forms\Exceptions\UnknownFormField;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

/**
 * A form with the fields naam, e-mail and bericht, in that order.
 */
function contactForm(): Form
{
    $form = Form::factory()->withKey('contact')->mailingTo('info@example.org')->create(['name' => 'Contact']);
    FormField::factory()->for($form)->withKey('naam')->atPosition(0)->create(['label' => 'Naam']);
    FormField::factory()->for($form)->withKey('e-mail')->atPosition(1)->create(['label' => 'E-mail', 'kind' => FieldKind::Email]);
    FormField::factory()->for($form)->withKey('bericht')->atPosition(2)->create(['label' => 'Bericht', 'kind' => FieldKind::LongText]);

    return $form;
}

/**
 * @return list<array{string, string, int}>
 */
function currentFields(Form $form): array
{
    return FormField::query()->ofForm($form->id)->current()->inOrder()->get()
        ->map(fn (FormField $field): array => [$field->key, $field->label, $field->position])->all();
}

it('changes the name and settings of a form, by the editor who changed it, and keeps its key', function (): void {
    $maker = Editor::factory()->create();
    $editor = Editor::factory()->create();
    $form = contactForm();
    $form->update(['created_by' => $maker->id]);

    $changed = ChangeForm::run($form, new FormDefinition(
        name: 'Vraag het ons',
        fields: [new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam')],
        purpose: 'Om je vraag te beantwoorden.',
        mailTo: null,
        confirms: false,
        afterSending: AfterSending::Message,
        thanksMessage: 'Dank je!',
    ), $editor->id);

    expect($changed->fresh()?->only(['key', 'name', 'purpose', 'mail_to', 'confirms', 'thanks_message', 'created_by', 'updated_by']))->toBe([
        'key' => 'contact',
        'name' => 'Vraag het ons',
        'purpose' => 'Om je vraag te beantwoorden.',
        'mail_to' => null,
        'confirms' => false,
        'thanks_message' => 'Dank je!',
        'created_by' => $maker->id,
        'updated_by' => $editor->id,
    ]);
});

it('changes, adds and moves fields in the order given', function (): void {
    $form = contactForm();

    ChangeForm::run($form, new FormDefinition('Contact', fields: [
        new FieldDefinition(FieldKind::LongText, 'Je vraag', key: 'bericht', help: 'Kort is goed.', required: true),
        new FieldDefinition(FieldKind::Phone, 'Telefoon'),
        new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam'),
        new FieldDefinition(FieldKind::Email, 'E-mail', key: 'e-mail'),
    ]));

    $question = FormField::query()->ofForm($form->id)->where('key', 'bericht')->firstOrFail();

    expect(currentFields($form))->toBe([['bericht', 'Je vraag', 0], ['telefoon', 'Telefoon', 1], ['naam', 'Naam', 2], ['e-mail', 'E-mail', 3]])
        ->and([$question->help, $question->required])->toBe(['Kort is goed.', true]);
});

it('removes a field the definition leaves out, and keeps its row and key', function (): void {
    $this->freezeSecond();
    $form = contactForm();

    ChangeForm::run($form, new FormDefinition('Contact', fields: [
        new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam'),
        new FieldDefinition(FieldKind::LongText, 'Bericht', key: 'bericht'),
    ]));

    $removed = FormField::query()->ofForm($form->id)->where('key', 'e-mail')->firstOrFail();

    expect(currentFields($form))->toBe([['naam', 'Naam', 0], ['bericht', 'Bericht', 1]])
        ->and($removed->removed_at?->equalTo(now()))->toBeTrue()
        ->and([$removed->label, $removed->kind])->toBe(['E-mail', FieldKind::Email]);
});

it('keeps the moment a field was removed when the form changes again', function (): void {
    $form = contactForm();
    FormField::query()->ofForm($form->id)->where('key', 'bericht')->update(['removed_at' => CarbonImmutable::parse('2026-12-01 10:00:00')]);

    ChangeForm::run($form, new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam')]));

    $removed = FormField::query()->ofForm($form->id)->where('key', 'bericht')->firstOrFail();

    expect($removed->removed_at?->equalTo(CarbonImmutable::parse('2026-12-01 10:00:00')))->toBeTrue();
});

it('gives a new field a key no field of the form ever had', function (): void {
    $form = contactForm();
    ChangeForm::run($form, new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam')]));

    ChangeForm::run($form, new FormDefinition('Contact', fields: [
        new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam'),
        new FieldDefinition(FieldKind::Email, 'E-mail'),
    ]));

    expect(currentFields($form))->toBe([['naam', 'Naam', 0], ['e-mail-2', 'E-mail', 1]])
        ->and(FormField::query()->ofForm($form->id)->count())->toBe(4);
});

it('refuses a key the form does not have, or has only for a field it removed, and changes nothing', function (string $key): void {
    $form = contactForm();
    FormField::factory()->for($form)->withKey('telefoon')->removed()->create();

    expect(fn () => ChangeForm::run($form, new FormDefinition('Andere naam', fields: [new FieldDefinition(FieldKind::ShortText, 'Iets', key: $key)])))
        ->toThrow(fn (UnknownFormField $unknown) => expect([$unknown->formId, $unknown->key])->toBe([$form->id, $key]));

    expect($form->fresh()?->name)->toBe('Contact')
        ->and(currentFields($form))->toHaveCount(3);
})->with(['adres', 'telefoon']);

it('refuses a definition it cannot take, and changes nothing', function (): void {
    $form = contactForm();

    expect(fn () => ChangeForm::run($form, new FormDefinition('', fields: [])))
        ->toThrow(fn (InvalidFormDefinition $invalid) => expect([$invalid->path, $invalid->error])->toBe(['name', FormDefinitionError::NameMissing]));

    expect(currentFields($form))->toHaveCount(3);
});

it('lets a field of a draft change its kind, and keeps its label and options', function (): void {
    $form = contactForm();

    ChangeForm::run($form, new FormDefinition('Contact', fields: [
        new FieldDefinition(FieldKind::Select, 'Naam', key: 'naam', settings: ['options' => ['Ja', 'Nee']]),
        new FieldDefinition(FieldKind::Choice, 'E-mail', key: 'e-mail', settings: ['options' => ['Ja', 'Nee']]),
    ]));

    $fields = FormField::query()->ofForm($form->id)->current()->inOrder()->get();

    expect($fields->map(fn (FormField $field): array => [$field->key, $field->kind, $field->label])->all())->toBe([
        ['naam', FieldKind::Select, 'Naam'],
        ['e-mail', FieldKind::Choice, 'E-mail'],
    ])
        ->and($fields[1]->settings)->toBeStoredAs(['options' => ['Ja', 'Nee'], 'other' => false]);
});

it('keeps the kind of a field once the form has been open, and changes nothing', function (FormState $state): void {
    $form = contactForm();
    $form->update(['state' => $state]);

    expect(fn () => ChangeForm::run($form, new FormDefinition('Andere naam', mailTo: 'info@example.org', fields: [
        new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam'),
        new FieldDefinition(FieldKind::ShortText, 'E-mail', key: 'e-mail'),
    ])))->toThrow(fn (InvalidFormDefinition $invalid) => expect([$invalid->path, $invalid->error])->toBe(['fields.1.kind', FormDefinitionError::KindFixed]));

    expect($form->fresh()?->name)->toBe('Contact')
        ->and(FormField::query()->ofForm($form->id)->where('key', 'e-mail')->value('kind'))->toBe(FieldKind::Email);
})->with([FormState::Open, FormState::Closed]);

it('lets a form that has been open take a new field of another kind in the place of one it removes', function (): void {
    $form = contactForm();
    $form->update(['state' => FormState::Open]);

    ChangeForm::run($form, new FormDefinition('Contact', mailTo: 'info@example.org', fields: [
        new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam'),
        new FieldDefinition(FieldKind::ShortText, 'E-mail'),
    ]));

    expect(currentFields($form))->toBe([['naam', 'Naam', 0], ['e-mail-2', 'E-mail', 1]]);
});

it('keeps an open form able to open', function (FormDefinition $definition, array $refusals): void {
    config(['made-cms-package.forms.mail_to' => null]);
    $form = contactForm();
    $form->update(['state' => FormState::Open]);

    expect(fn () => ChangeForm::run($form, $definition))
        ->toThrow(fn (FormCannotOpen $refused) => expect($refused->refusals)->toBe($refusals));

    expect($form->fresh()?->only(['name', 'mail_to', 'state']))->toBe(['name' => 'Contact', 'mail_to' => 'info@example.org', 'state' => FormState::Open])
        ->and(currentFields($form))->toHaveCount(3);
})->with([
    'without fields' => [new FormDefinition('Leeg', mailTo: 'info@example.org'), [OpenFormRefusal::NoFields]],
    'without an address' => [new FormDefinition('Zonder adres', fields: [new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam')]), [OpenFormRefusal::NoAddress]],
    'to a page without a page' => [new FormDefinition('Naar een pagina', fields: [new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam')], mailTo: 'info@example.org', afterSending: AfterSending::Page), [OpenFormRefusal::NoThanksPage]],
]);

it('lets a draft or a closed form be anything while it is not open', function (FormState $state): void {
    config(['made-cms-package.forms.mail_to' => null]);
    $form = contactForm();
    $form->update(['state' => $state]);

    $changed = ChangeForm::run($form, new FormDefinition('Leeg'));

    expect($changed->state)->toBe($state)
        ->and(currentFields($form))->toBe([]);
})->with([FormState::Draft, FormState::Closed]);

it('lets an open form without an address of its own mail to the default address', function (): void {
    config(['made-cms-package.forms.mail_to' => 'info@example.org']);
    $form = contactForm();
    $form->update(['state' => FormState::Open]);

    $changed = ChangeForm::run($form, new FormDefinition('Contact', fields: [new FieldDefinition(FieldKind::ShortText, 'Naam', key: 'naam')]));

    expect($changed->mail_to)->toBeNull()
        ->and($changed->state)->toBe(FormState::Open);
});

it('changes the form as it is now, not as it was read', function (): void {
    $form = contactForm();
    Form::query()->whereKey($form->id)->update(['state' => FormState::Open]);
    config(['made-cms-package.forms.mail_to' => null]);

    expect(fn () => ChangeForm::run($form, new FormDefinition('Leeg', mailTo: 'info@example.org')))
        ->toThrow(FormCannotOpen::class);
});
