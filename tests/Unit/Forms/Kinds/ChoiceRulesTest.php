<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Kinds\ChoiceRules;

it('tidies its settings, with a default for each it leaves out', function (array $settings, array $tidied): void {
    expect(FieldKind::Choice->rules()->tidy($settings, 'fields.0.settings'))->toBe($tidied);
})->with([
    'options' => [['options' => [' Bedrijfsuitje ', 'Verjaardag']], ['options' => ['Bedrijfsuitje', 'Verjaardag'], 'other' => false]],
    'with something else' => [['options' => ['Ja'], 'other' => true], ['options' => ['Ja'], 'other' => true]],
    'as many options as it holds' => [['options' => array_map(strval(...), range(1, 100))], ['options' => array_map(strval(...), range(1, 100)), 'other' => false]],
]);

it('refuses a setting it cannot take, and says where', function (array $settings, string $setting, FormDefinitionError $error): void {
    $refusal = formDefinitionRefusal(fn (): array => FieldKind::Choice->rules()->tidy($settings, 'fields.0.settings'));

    expect($refusal->path)->toBe("fields.0.settings.{$setting}")
        ->and($refusal->error)->toBe($error);
})->with([
    'no options' => [[], 'options', FormDefinitionError::OptionsMissing],
    'an empty list' => [['options' => []], 'options', FormDefinitionError::OptionsMissing],
    'options that are no list' => [['options' => 'Ja, Nee'], 'options', FormDefinitionError::SettingInvalid],
    'too many options' => [['options' => array_map(strval(...), range(1, 101))], 'options', FormDefinitionError::TooManyOptions],
    'an empty option' => [['options' => ['Ja', '  ']], 'options.1', FormDefinitionError::OptionMissing],
    'an option that is no text' => [['options' => ['Ja', 2]], 'options.1', FormDefinitionError::SettingInvalid],
    'a long option' => [['options' => [str_repeat('o', 256)]], 'options.0', FormDefinitionError::SettingTooLong],
    'an option twice' => [['options' => ['Ja', 'Nee', ' ja ']], 'options.2', FormDefinitionError::OptionRepeated],
    'the option of something else' => [['options' => ['Ja', ChoiceRules::OTHER]], 'options.1', FormDefinitionError::SettingInvalid],
    'something else as text' => [['options' => ['Ja'], 'other' => '1'], 'other', FormDefinitionError::SettingInvalid],
    'a setting of another kind' => [['options' => ['Ja'], 'max_choices' => 1], 'max_choices', FormDefinitionError::SettingUnknown],
]);
