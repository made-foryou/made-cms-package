<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;

it('tidies its settings, with a default for each it leaves out', function (array $settings, array $tidied): void {
    expect(FieldKind::Email->rules()->tidy($settings, 'fields.0.settings'))->toBe($tidied);
})->with([
    'nothing' => [[], ['confirm' => false]],
    'twice' => [['confirm' => true], ['confirm' => true]],
]);

it('refuses a setting it cannot take, and says where', function (array $settings, string $setting, FormDefinitionError $error): void {
    $refusal = formDefinitionRefusal(fn (): array => FieldKind::Email->rules()->tidy($settings, 'fields.0.settings'));

    expect($refusal->path)->toBe("fields.0.settings.{$setting}")
        ->and($refusal->error)->toBe($error);
})->with([
    'a setting of another kind' => [['max_length' => 100], 'max_length', FormDefinitionError::SettingUnknown],
    'twice as a number' => [['confirm' => 1], 'confirm', FormDefinitionError::SettingInvalid],
]);

it('takes an email address', function (mixed $sent, array $settings, ?string $answer): void {
    expect(takenAnswer(FieldKind::Email, $sent, $settings))->toBe($answer);
})->with([
    'an address' => [' naam@example.org ', [], 'naam@example.org'],
    'nothing' => ['', [], null],
    'twice the same, in other letters' => [['address' => 'naam@example.org', 'again' => ' Naam@Example.org'], ['confirm' => true], 'naam@example.org'],
    'twice, while once is enough' => [['address' => 'naam@example.org', 'again' => 'naam@example.org'], [], null],
]);

it('refuses an answer it cannot take', function (mixed $sent, array $settings, AnswerError $error): void {
    expect(answerRefusal(FieldKind::Email, $sent, $settings)->error)->toBe($error);
})->with([
    'nothing, while it is required' => [null, [], AnswerError::Empty],
    'half an address' => ['naam@', [], AnswerError::EmailInvalid],
    'an address too long to deliver' => [str_repeat('a', 64).'@'.str_repeat('b', 63).'.'.str_repeat('c', 63).'.'.str_repeat('d', 58).'.org', [], AnswerError::EmailInvalid],
    'two other addresses' => [['address' => 'een@example.org', 'again' => 'twee@example.org'], ['confirm' => true], AnswerError::EmailsDiffer],
    'once, while twice is asked' => ['naam@example.org', ['confirm' => true], AnswerError::EmailsDiffer],
]);
