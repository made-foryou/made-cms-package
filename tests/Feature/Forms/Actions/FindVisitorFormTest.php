<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Actions\FindVisitorForm;
use Made\CmsPackage\Forms\Data\ShownField;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

it('gives an open form with its current fields in their order', function (): void {
    $form = Form::factory()->open()->withKey('contact')->create(['name' => 'Contact', 'thanks_message' => 'Tot gauw!']);
    FormField::factory()->for($form)->withKey('bericht')->atPosition(1)->create(['kind' => FieldKind::LongText, 'label' => 'Je bericht', 'settings' => ['max_length' => 500, 'counter' => true]]);
    FormField::factory()->for($form)->withKey('naam')->atPosition(0)->create(['label' => 'Naam', 'help' => 'Zoals op je pas', 'required' => true]);
    FormField::factory()->for($form)->withKey('oud')->atPosition(2)->removed()->create();
    FormField::factory()->withKey('van-een-ander')->create();

    $shown = FindVisitorForm::run('contact');

    expect($shown)
        ->key->toBe('contact')
        ->state->toBe(FormState::Open)
        ->and(array_map(fn (ShownField $field): string => $field->key, $shown->fields))->toBe(['naam', 'bericht'])
        ->and($shown->fields[0])
        ->kind->toBe(FieldKind::ShortText)
        ->label->toBe('Naam')
        ->help->toBe('Zoals op je pas')
        ->required->toBeTrue()
        ->attributes->toMatchArray(['type' => 'text', 'required' => true])
        ->and($shown->fields[1])
        ->required->toBeFalse()
        ->attributes->toMatchArray(['maxlength' => 500])
        ->and($shown->fields[1]->parts->counted)->toBe(500);
});

it('gives a closed form without its fields, as nobody fills it in', function (): void {
    $form = Form::factory()->closed()->withKey('contact')->create();
    FormField::factory()->for($form)->create();

    expect(FindVisitorForm::run('contact'))->state->toBe(FormState::Closed)->fields->toBe([]);
});

it('gives a draft only while the page is edited', function (): void {
    $form = Form::factory()->withKey('contact')->create();
    FormField::factory()->for($form)->withKey('naam')->create();

    expect(FindVisitorForm::run('contact'))->toBeNull()
        ->and(FindVisitorForm::run('contact', editing: true))->state->toBe(FormState::Draft)->fields->toHaveCount(1);
});

it('finds a form only by its exact key, whatever the database takes for the same', function (string $key): void {
    Form::factory()->open()->withKey('contact')->create();

    expect(FindVisitorForm::run($key))->toBeNull();
})->with(['Contact', 'contáct', 'contact ']);

it('gives nothing for a key no form has', function (): void {
    expect(FindVisitorForm::run('contact'))->toBeNull()
        ->and(FindVisitorForm::run('contact', editing: true))->toBeNull();
});
