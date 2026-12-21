<?php

declare(strict_types=1);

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
    'a highest below the lowest' => [['min' => 10, 'max' => 2], 'max', FormDefinitionError::RangeReversed],
    'a long word after it' => [['unit' => str_repeat('u', 31)], 'unit', FormDefinitionError::SettingTooLong],
    'whole as text' => [['whole' => 'ja'], 'whole', FormDefinitionError::SettingInvalid],
]);
