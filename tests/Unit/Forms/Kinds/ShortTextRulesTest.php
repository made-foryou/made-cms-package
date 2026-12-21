<?php

declare(strict_types=1);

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
