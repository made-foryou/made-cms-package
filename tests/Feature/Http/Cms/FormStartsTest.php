<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Made\CmsPackage\Forms\Actions\CheckFormDefinition;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Data\FormDefinition;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Http\Cms\FormStarts;

/**
 * @param  list<FieldDefinition>  $fields
 * @return list<array{string, FieldKind, bool}>
 */
function startFields(array $fields): array
{
    return array_map(static fn (FieldDefinition $field): array => [$field->label, $field->kind, $field->required], $fields);
}

it('starts a question with a name, an e-mail address and a message', function (): void {
    expect(startFields(FormStarts::fields('question')))->toBe([
        ['Naam', FieldKind::ShortText, true],
        ['E-mailadres', FieldKind::Email, true],
        ['Bericht', FieldKind::LongText, true],
    ]);
});

it('starts a request with a phone number and a remark a visitor may leave out', function (): void {
    expect(startFields(FormStarts::fields('application')))->toBe([
        ['Naam', FieldKind::ShortText, true],
        ['E-mailadres', FieldKind::Email, true],
        ['Telefoonnummer', FieldKind::Phone, false],
        ['Opmerking', FieldKind::LongText, false],
    ]);
});

it('gives fields a form can be made of, the name as the name of the sender', function (string $start): void {
    $checked = CheckFormDefinition::run(new FormDefinition('Contact', FormStarts::fields($start)));

    expect($checked->fields[0]->settings['content'])->toBe('name')
        ->and(array_filter($checked->fields, static fn (FieldDefinition $field): bool => $field->key !== null))->toBe([]);
})->with(FormStarts::all());

it('labels the fields in the language of the site, which visitors read, and explains the starts in that of the CMS', function (): void {
    config(['made-cms-package.launcher.locale' => 'nl']);
    app()->setLocale('en');

    $options = FormStarts::options('question', 'nl');

    expect(FormStarts::fields('question')[1]->label)->toBe('Email address')
        ->and($options[0]['name'])->toBe('Een vraag of bericht')
        ->and($options[0]['fields'][1])->toBe(['label' => 'Email address', 'kind' => 'E-mailadres', 'required' => true]);
});

it('offers every start, with the chosen one checked and the first when the choice is none of them', function (mixed $chosen, string $checked): void {
    $options = FormStarts::options($chosen, 'nl');

    expect(array_column($options, 'value'))->toBe(['question', 'application'])
        ->and(array_column(array_filter($options, static fn (array $option): bool => $option['chosen']), 'value'))->toBe([$checked]);
})->with([
    'another' => ['application', 'application'],
    'nothing yet' => [null, 'question'],
    'none of them' => ['newsletter', 'question'],
    'no text' => [['question'], 'question'],
]);

it('takes only a start there is', function (mixed $value, bool $passes): void {
    expect(Validator::make([FormStarts::FIELD => $value], [FormStarts::FIELD => FormStarts::rules()])->passes())->toBe($passes);
})->with([
    ['question', true],
    ['application', true],
    ['newsletter', false],
    [['question'], false],
    [null, false],
]);

it('has a name for every kind of field in both languages', function (FieldKind $kind, string $locale): void {
    expect(app('translator')->hasForLocale('made-cms-package::forms.kinds.'.$kind->value, $locale))->toBeTrue();
})->with(FieldKind::cases())->with(['nl', 'en']);
