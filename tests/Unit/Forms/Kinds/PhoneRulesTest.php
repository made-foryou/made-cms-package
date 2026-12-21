<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;

it('tidies its settings, with a default for each it leaves out', function (array $settings, array $tidied): void {
    expect(FieldKind::Phone->rules()->tidy($settings, 'fields.0.settings'))->toBe($tidied);
})->with([
    'nothing' => [[], ['dutch_only' => false]],
    'only Dutch numbers' => [['dutch_only' => true], ['dutch_only' => true]],
]);

it('refuses a setting it cannot take, and says where', function (array $settings, string $setting, FormDefinitionError $error): void {
    $refusal = formDefinitionRefusal(fn (): array => FieldKind::Phone->rules()->tidy($settings, 'fields.0.settings'));

    expect($refusal->path)->toBe("fields.0.settings.{$setting}")
        ->and($refusal->error)->toBe($error);
})->with([
    'a setting of another kind' => [['confirm' => true], 'confirm', FormDefinitionError::SettingUnknown],
    'only Dutch as text' => [['dutch_only' => 'true'], 'dutch_only', FormDefinitionError::SettingInvalid],
]);

it('takes a phone number as the visitor wrote it', function (mixed $sent, array $settings, ?string $answer): void {
    expect(takenAnswer(FieldKind::Phone, $sent, $settings))->toBe($answer);
})->with([
    'a mobile number' => [' 06  12345678 ', [], '06 12345678'],
    'a number abroad' => ['+44 20 7946 0958', [], '+44 20 7946 0958'],
    'with a dash' => ['010-1234567', [], '010-1234567'],
    'with brackets' => ['(010) 123 4567', [], '(010) 123 4567'],
    'nothing' => ['', [], null],
    'a Dutch number' => ['0612345678', ['dutch_only' => true], '0612345678'],
    'a Dutch number from abroad' => ['+31 (0)6 12345678', ['dutch_only' => true], '+31 (0)6 12345678'],
    'a Dutch number with 00' => ['0031 6 12345678', ['dutch_only' => true], '0031 6 12345678'],
]);

it('refuses an answer it cannot take', function (mixed $sent, array $settings, AnswerError $error): void {
    expect(answerRefusal(FieldKind::Phone, $sent, $settings)->error)->toBe($error);
})->with([
    'nothing, while it is required' => [null, [], AnswerError::Empty],
    'words' => ['bel me', [], AnswerError::PhoneInvalid],
    'too few digits' => ['12', [], AnswerError::PhoneInvalid],
    'too many digits' => ['+31 6 1234 5678 90123', [], AnswerError::PhoneInvalid],
    'a number abroad, while only Dutch numbers are asked' => ['+44 20 7946 0958', ['dutch_only' => true], AnswerError::DutchPhoneInvalid],
    'a digit short' => ['061234567', ['dutch_only' => true], AnswerError::DutchPhoneInvalid],
]);
