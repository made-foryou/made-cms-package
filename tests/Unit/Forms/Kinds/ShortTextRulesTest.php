<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Enums\ShortTextContent;

it('tidies its settings, with a default for each it leaves out', function (array $settings, array $tidied): void {
    expect(FieldKind::ShortText->rules()->tidy($settings, 'fields.0.settings'))->toBe($tidied);
})->with([
    'nothing' => [[], ['content' => 'free', 'placeholder' => null, 'max_length' => null]],
    'everything' => [
        ['content' => 'postal_code', 'placeholder' => ' 1234 AB ', 'max_length' => 7],
        ['content' => 'postal_code', 'placeholder' => '1234 AB', 'max_length' => 7],
    ],
    'an enum, a number as text and an empty example' => [
        ['content' => ShortTextContent::Url, 'placeholder' => '  ', 'max_length' => '255'],
        ['content' => 'url', 'placeholder' => null, 'max_length' => 255],
    ],
    'no limit as text' => [['max_length' => ''], ['content' => 'free', 'placeholder' => null, 'max_length' => null]],
]);

it('refuses a setting it cannot take, and says where', function (array $settings, string $setting, FormDefinitionError $error): void {
    $refusal = formDefinitionRefusal(fn (): array => FieldKind::ShortText->rules()->tidy($settings, 'fields.0.settings'));

    expect($refusal->path)->toBe("fields.0.settings.{$setting}")
        ->and($refusal->error)->toBe($error);
})->with([
    'a setting of another kind' => [['options' => ['Ja']], 'options', FormDefinitionError::SettingUnknown],
    'an unknown content' => [['content' => 'shoe_size'], 'content', FormDefinitionError::SettingInvalid],
    'a content that is no text' => [['content' => 3], 'content', FormDefinitionError::SettingInvalid],
    'a long example' => [['placeholder' => str_repeat('v', 101)], 'placeholder', FormDefinitionError::SettingTooLong],
    'an example that is no text' => [['placeholder' => ['1234 AB']], 'placeholder', FormDefinitionError::SettingInvalid],
    'no characters at all' => [['max_length' => 0], 'max_length', FormDefinitionError::SettingOutOfRange],
    'more than a short text holds' => [['max_length' => 256], 'max_length', FormDefinitionError::SettingOutOfRange],
    'a limit that is no whole number' => [['max_length' => '7.5'], 'max_length', FormDefinitionError::SettingInvalid],
]);

it('takes an answer on one line, tidied', function (mixed $sent, array $settings, ?string $answer): void {
    expect(takenAnswer(FieldKind::ShortText, $sent, $settings))->toBe($answer);
})->with([
    'a name' => [' Jan  de   Vries ', [], 'Jan de Vries'],
    'a number' => [12345, [], '12345'],
    'nothing' => [null, [], null],
    'only spaces' => ['   ', [], null],
    'a list instead of a text' => [['Jan'], [], null],
    'as long as it holds' => [str_repeat('é', 255), [], str_repeat('é', 255)],
    'as long as the editor allows' => ['1234567', ['max_length' => 7], '1234567'],
    'a postcode' => ['1234ab', ['content' => 'postal_code'], '1234 AB'],
    'a postcode with spaces' => [' 1234  ab ', ['content' => 'postal_code'], '1234 AB'],
    'a web address without its start' => ['example.org/contact', ['content' => 'url'], 'https://example.org/contact'],
    'a web address' => ['http://example.org', ['content' => 'url'], 'http://example.org'],
]);

it('refuses an answer it cannot take', function (mixed $sent, array $settings, AnswerError $error, array $parameters): void {
    $refusal = answerRefusal(FieldKind::ShortText, $sent, $settings);

    expect([$refusal->error, $refusal->parameters])->toBe([$error, $parameters]);
})->with([
    'nothing, while it is required' => [null, [], AnswerError::Empty, []],
    'more than it holds' => [str_repeat('a', 256), [], AnswerError::TooLong, ['max' => 255]],
    'more than the editor allows' => ['12345678', ['max_length' => 7], AnswerError::TooLong, ['max' => 7]],
    'a postcode starting with 0' => ['0123 AB', ['content' => 'postal_code'], AnswerError::PostcodeInvalid, []],
    'a postcode with letters never given' => ['1234 SA', ['content' => 'postal_code'], AnswerError::PostcodeInvalid, []],
    'a postcode without letters' => ['1234', ['content' => 'postal_code'], AnswerError::PostcodeInvalid, []],
    'words as a web address' => ['mijn site', ['content' => 'url'], AnswerError::UrlInvalid, []],
    'a web address of another kind' => ['ftp://example.org', ['content' => 'url'], AnswerError::UrlInvalid, []],
    'a web address without a domain' => ['localhost', ['content' => 'url'], AnswerError::UrlInvalid, []],
    'a script as a web address' => ['javascript:alert(1)', ['content' => 'url'], AnswerError::UrlInvalid, []],
]);
