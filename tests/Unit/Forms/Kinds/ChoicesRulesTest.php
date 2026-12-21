<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;

it('tidies its settings, with a default for each it leaves out', function (array $settings, array $tidied): void {
    expect(FieldKind::Choices->rules()->tidy($settings, 'fields.0.settings'))->toBe($tidied);
})->with([
    'options' => [['options' => ['Koffie', 'Thee']], ['options' => ['Koffie', 'Thee'], 'min_choices' => null, 'max_choices' => null]],
    'at least one, at most all' => [
        ['options' => ['Koffie', 'Thee', 'Water'], 'min_choices' => '1', 'max_choices' => 3],
        ['options' => ['Koffie', 'Thee', 'Water'], 'min_choices' => 1, 'max_choices' => 3],
    ],
    'exactly two' => [
        ['options' => ['Koffie', 'Thee', 'Water'], 'min_choices' => 2, 'max_choices' => 2],
        ['options' => ['Koffie', 'Thee', 'Water'], 'min_choices' => 2, 'max_choices' => 2],
    ],
]);

it('refuses a setting it cannot take, and says where', function (array $settings, string $setting, FormDefinitionError $error): void {
    $refusal = formDefinitionRefusal(fn (): array => FieldKind::Choices->rules()->tidy($settings, 'fields.0.settings'));

    expect($refusal->path)->toBe("fields.0.settings.{$setting}")
        ->and($refusal->error)->toBe($error);
})->with([
    'no options' => [['min_choices' => 1], 'options', FormDefinitionError::OptionsMissing],
    'at least none' => [['options' => ['Koffie', 'Thee'], 'min_choices' => 0], 'min_choices', FormDefinitionError::SettingOutOfRange],
    'at least more than there are' => [['options' => ['Koffie', 'Thee'], 'min_choices' => 3], 'min_choices', FormDefinitionError::SettingOutOfRange],
    'at most more than there are' => [['options' => ['Koffie', 'Thee'], 'max_choices' => 3], 'max_choices', FormDefinitionError::SettingOutOfRange],
    'at most fewer than at least' => [['options' => ['Koffie', 'Thee', 'Water'], 'min_choices' => 3, 'max_choices' => 2], 'max_choices', FormDefinitionError::RangeReversed],
    'something else' => [['options' => ['Koffie'], 'other' => true], 'other', FormDefinitionError::SettingUnknown],
]);

it('takes any of its options, in their order', function (mixed $sent, array $settings, ?array $answer): void {
    expect(takenAnswer(FieldKind::Choices, $sent, ['options' => ['Koffie', 'Thee', 'Water'], ...$settings]))->toBe($answer);
})->with([
    'two' => [['Water', 'Koffie'], [], ['Koffie', 'Water']],
    'one twice' => [['Thee', 'Thee'], [], ['Thee']],
    'one, sent as a text' => ['Thee', [], ['Thee']],
    'nothing' => [[], [], null],
    'only empty ones' => [['', ' '], [], null],
    'at least as many as asked' => [['Koffie', 'Thee'], ['min_choices' => 2], ['Koffie', 'Thee']],
    'at most as many as allowed' => [['Koffie', 'Thee'], ['max_choices' => 2], ['Koffie', 'Thee']],
]);

it('refuses an answer it cannot take', function (mixed $sent, array $settings, AnswerError $error, array $parameters): void {
    $refusal = answerRefusal(FieldKind::Choices, $sent, ['options' => ['Koffie', 'Thee', 'Water'], ...$settings]);

    expect([$refusal->error, $refusal->parameters])->toBe([$error, $parameters]);
})->with([
    'nothing, while it is required' => [[], [], AnswerError::NothingChosen, []],
    'nothing, while it asks for at least two' => [null, ['min_choices' => 2], AnswerError::TooFewChosen, ['min' => 2]],
    'an option it does not have' => [['Koffie', 'Bier'], [], AnswerError::NothingChosen, []],
    'a list in the list' => [['Koffie', ['Thee']], [], AnswerError::NothingChosen, []],
    'fewer than asked' => [['Koffie'], ['min_choices' => 2], AnswerError::TooFewChosen, ['min' => 2]],
    'more than allowed' => [['Koffie', 'Thee', 'Water'], ['max_choices' => 2], AnswerError::TooManyChosen, ['max' => 2]],
]);
