<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;

it('tidies its settings, with a default for each it leaves out', function (array $settings, array $tidied): void {
    expect(FieldKind::Number->rules()->tidy($settings, 'fields.0.settings'))->toBe($tidied);
})->with([
    'nothing' => [[], ['min' => null, 'max' => null, 'unit' => null, 'whole' => true]],
    'everything' => [
        ['min' => 2, 'max' => 60, 'unit' => ' personen ', 'whole' => true],
        ['min' => 2, 'max' => 60, 'unit' => 'personen', 'whole' => true],
    ],
    'numbers as text, with a comma' => [
        ['min' => '0,5', 'max' => ' 12 ', 'whole' => false],
        ['min' => 0.5, 'max' => 12, 'unit' => null, 'whole' => false],
    ],
    'below zero, and one number for both' => [
        ['min' => -10, 'max' => -10.0],
        ['min' => -10, 'max' => -10, 'unit' => null, 'whole' => true],
    ],
]);

it('refuses a setting it cannot take, and says where', function (array $settings, string $setting, FormDefinitionError $error): void {
    $refusal = formDefinitionRefusal(fn (): array => FieldKind::Number->rules()->tidy($settings, 'fields.0.settings'));

    expect($refusal->path)->toBe("fields.0.settings.{$setting}")
        ->and($refusal->error)->toBe($error);
})->with([
    'a setting of another kind' => [['max_length' => 3], 'max_length', FormDefinitionError::SettingUnknown],
    'a lowest that is no number' => [['min' => 'twee'], 'min', FormDefinitionError::SettingInvalid],
    'a highest that is too big' => [['max' => 10 ** 13], 'max', FormDefinitionError::SettingInvalid],
    'a broken lowest for whole numbers' => [['min' => '0,5'], 'min', FormDefinitionError::SettingInvalid],
    'a broken highest for whole numbers' => [['max' => 9.5], 'max', FormDefinitionError::SettingInvalid],
    'a point before three digits, which may mean thousands' => [['min' => '1.000'], 'min', FormDefinitionError::SettingInvalid],
    'a point before three digits in a broken number' => [['max' => '12.500', 'whole' => false], 'max', FormDefinitionError::SettingInvalid],
    'a highest below the lowest' => [['min' => 10, 'max' => 2], 'max', FormDefinitionError::RangeReversed],
    'a long word after it' => [['unit' => str_repeat('u', 31)], 'unit', FormDefinitionError::SettingTooLong],
    'whole as text' => [['whole' => 'ja'], 'whole', FormDefinitionError::SettingInvalid],
]);

it('takes a number', function (mixed $sent, array $settings, int|float|null $answer): void {
    expect(takenAnswer(FieldKind::Number, $sent, $settings))->toBe($answer);
})->with([
    'a whole number' => [' 12 ', [], 12],
    'below zero' => ['-3', [], -3],
    'a whole number with a comma' => ['12,0', [], 12],
    'a number as a number' => [12, [], 12],
    'nothing' => ['', [], null],
    'with a comma' => ['12,5', ['whole' => false], 12.5],
    'with a point' => ['0.25', ['whole' => false], 0.25],
    'thousands with a space' => ['1 000', [], 1000],
    'a comma before three digits' => ['1,500', ['whole' => false], 1.5],
    'a point before two digits' => ['1.50', ['whole' => false], 1.5],
    'a point before four digits' => ['0.1250', ['whole' => false], 0.125],
    'the lowest' => ['2', ['min' => 2, 'max' => 60], 2],
    'the highest' => ['60', ['min' => 2, 'max' => 60], 60],
]);

it('refuses an answer it cannot take', function (mixed $sent, array $settings, AnswerError $error, array $parameters): void {
    $refusal = answerRefusal(FieldKind::Number, $sent, $settings);

    expect([$refusal->error, $refusal->parameters])->toBe([$error, $parameters]);
})->with([
    'nothing, while it is required' => ['', [], AnswerError::Empty, []],
    'a word, while a whole number is asked' => ['twaalf', [], AnswerError::NotWhole, []],
    'a broken number, while a whole number is asked' => ['12,5', [], AnswerError::NotWhole, []],
    'a word' => ['twaalf', ['whole' => false], AnswerError::NotANumber, []],
    'a point before three digits, while a whole number is asked' => ['1.000', [], AnswerError::ThousandsSeparator, []],
    'a point before three digits' => ['12.500', ['whole' => false], AnswerError::ThousandsSeparator, []],
    'thousands with points' => ['1.000.000', ['whole' => false], AnswerError::ThousandsSeparator, []],
    'thousands with a point below zero' => ['-1.000', ['whole' => false], AnswerError::ThousandsSeparator, []],
    'thousands with a point, outside the range' => ['1.000', ['min' => 1, 'max' => 8], AnswerError::ThousandsSeparator, []],
    'below the lowest' => ['1', ['min' => 2, 'max' => 60], AnswerError::OutOfRange, ['min' => 2, 'max' => 60]],
    'above the highest' => ['61', ['min' => 2, 'max' => 60], AnswerError::OutOfRange, ['min' => 2, 'max' => 60]],
    'below the lowest, without a highest' => ['1', ['min' => 2], AnswerError::OutOfRange, ['min' => 2]],
    'above the highest, without a lowest' => ['0,5', ['max' => 0.25, 'whole' => false], AnswerError::OutOfRange, ['max' => 0.25]],
]);
