<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Exceptions\InvalidAnswer;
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

it('takes one of its options, or something else when it allows it', function (mixed $sent, array $settings, string|array|null $answer): void {
    expect(takenAnswer(FieldKind::Choice, $sent, ['options' => ['Bedrijfsuitje', 'Verjaardag'], ...$settings]))->toBe($answer);
})->with([
    'an option' => ['Verjaardag', [], 'Verjaardag'],
    'an option, sent with an empty something else' => [['option' => 'Verjaardag', 'other' => ''], ['other' => true], 'Verjaardag'],
    'something else' => [['option' => ChoiceRules::OTHER, 'other' => ' Bruiloft '], ['other' => true], ['other' => 'Bruiloft']],
    'something else, written down without choosing it' => [['other' => ' Bruiloft '], ['other' => true], ['other' => 'Bruiloft']],
    'an option, with something else written down too' => [['option' => 'Verjaardag', 'other' => 'Bruiloft'], ['other' => true], 'Verjaardag'],
    'nothing' => ['', [], null],
    'nothing, sent as a list' => [['option' => '', 'other' => ' '], ['other' => true], null],
]);

it('refuses an answer it cannot take', function (mixed $sent, array $settings, AnswerError $error, array $parameters): void {
    $refusal = answerRefusal(FieldKind::Choice, $sent, ['options' => ['Bedrijfsuitje', 'Verjaardag'], ...$settings]);

    expect([$refusal->error, $refusal->parameters])->toBe([$error, $parameters]);
})->with([
    'nothing, while it is required' => [null, [], AnswerError::NothingChosen, []],
    'an option it does not have' => ['Feest', [], AnswerError::NothingChosen, []],
    'something else, while it does not allow it' => [ChoiceRules::OTHER, [], AnswerError::NothingChosen, []],
    'something else, without saying what' => [['option' => ChoiceRules::OTHER, 'other' => ' '], ['other' => true], AnswerError::OtherMissing, []],
    'something else, too long' => [['option' => ChoiceRules::OTHER, 'other' => str_repeat('a', 256)], ['other' => true], AnswerError::TooLong, ['max' => 255]],
]);

it('refuses something else written down where it is not allowed any more, also when it is not required', function (): void {
    $rules = FieldKind::Choice->rules();
    $settings = $rules->tidy(['options' => ['Ja']], 'settings');

    expect(fn () => $rules->check(['other' => 'Bruiloft'], $settings, false, CarbonImmutable::parse('2027-03-10')))
        ->toThrow(fn (InvalidAnswer $invalid) => expect($invalid->refusal->error)->toBe(AnswerError::NothingChosen));
});

it('refuses something else without saying what, also when it is not required', function (): void {
    $rules = FieldKind::Choice->rules();
    $settings = $rules->tidy(['options' => ['Ja'], 'other' => true], 'settings');

    expect(fn () => $rules->check(['option' => ChoiceRules::OTHER], $settings, false, CarbonImmutable::parse('2027-03-10')))
        ->toThrow(fn (InvalidAnswer $invalid) => expect($invalid->refusal->error)->toBe(AnswerError::OtherMissing));
});
