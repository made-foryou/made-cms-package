<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Actions\ReadBackAnswers;
use Made\CmsPackage\Forms\Data\TypedLine;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

/**
 * What a visitor typed into a form of one field per kind, as label => text.
 *
 * @param  array<string, array{FieldKind, array<string, mixed>}>  $fields  by their key
 * @param  array<string, mixed>  $sent
 * @return array<string, string>
 */
function readBack(array $fields, array $sent): array
{
    $form = Form::factory()->closed()->create();

    foreach (array_keys($fields) as $position => $key) {
        [$kind, $settings] = $fields[$key];
        FormField::factory()->for($form)->withKey($key)->atPosition($position)->create(['kind' => $kind, 'label' => ucfirst($key), 'required' => true, 'settings' => $settings]);
    }

    return array_column(array_map(fn (TypedLine $line): array => [$line->label, $line->text], ReadBackAnswers::run($form->key, $sent)), 1, 0);
}

it('reads back what a visitor typed, by the label of each field and in their order', function (): void {
    expect(readBack([
        'naam' => [FieldKind::ShortText, []],
        'dag' => [FieldKind::Date, []],
        'onderwerp' => [FieldKind::Choice, ['options' => ['Een vraag'], 'other' => true]],
        'dagen' => [FieldKind::Choices, ['options' => ['Maandag', 'Dinsdag']]],
        'akkoord' => [FieldKind::Checkbox, []],
        'bericht' => [FieldKind::LongText, []],
    ], [
        'bericht' => "Hallo,\r\n\r\nIs de zaal vrij?",
        'naam' => ' Robin Bakker ',
        'dag' => '2027-03-14',
        'onderwerp' => ['option' => '_other', 'other' => 'De zaal'],
        'dagen' => ['Dinsdag', 'Maandag'],
        'akkoord' => '1',
        'website' => 'van een bot',
    ]))->toBe([
        'Naam' => 'Robin Bakker',
        'Dag' => '14 maart 2027',
        'Onderwerp' => 'Anders: De zaal',
        'Dagen' => 'Maandag, Dinsdag',
        'Akkoord' => 'Ja',
        'Bericht' => "Hallo,\n\nIs de zaal vrij?",
    ]);
});

it('reads an answer the field refuses as it was typed', function (): void {
    expect(readBack([
        'e-mail' => [FieldKind::Email, ['confirm' => true]],
        'aantal' => [FieldKind::Number, ['max' => 10]],
        'onderwerp' => [FieldKind::Choice, ['options' => ['Een vraag'], 'other' => true]],
        'dagen' => [FieldKind::Choices, ['options' => ['Maandag', 'Dinsdag'], 'min_choices' => 2]],
    ], [
        'e-mail' => ['address' => 'robin@', 'again' => ''],
        'aantal' => '12',
        'onderwerp' => ['option' => '_other', 'other' => str_repeat('a', 256)],
        'dagen' => ['Maandag'],
    ]))->toBe([
        'E-mail' => 'robin@',
        'Aantal' => '12',
        'Onderwerp' => str_repeat('a', 256),
        'Dagen' => 'Maandag',
    ]);
});

it('leaves out what was not filled in, and a value of another shape', function (): void {
    expect(readBack([
        'naam' => [FieldKind::ShortText, []],
        'bericht' => [FieldKind::LongText, []],
        'akkoord' => [FieldKind::Checkbox, []],
        'onderwerp' => [FieldKind::Choice, ['options' => ['Een vraag'], 'other' => true]],
        'dagen' => [FieldKind::Choices, ['options' => ['Maandag']]],
    ], ['naam' => '', 'bericht' => ['een', 'lijst'], 'onderwerp' => ['option' => ['x']], 'dagen' => [['x'], "\xB1\x31"]]))->toBe([]);
});
