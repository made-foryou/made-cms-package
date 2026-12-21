<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;

it('tidies its settings, with a default for each it leaves out', function (array $settings, array $tidied): void {
    expect(FieldKind::LongText->rules()->tidy($settings, 'fields.0.settings'))->toBe($tidied);
})->with([
    'nothing' => [[], ['rows' => 'normal', 'max_length' => null, 'counter' => false]],
    'everything' => [
        ['rows' => 'large', 'max_length' => 5000, 'counter' => true],
        ['rows' => 'large', 'max_length' => 5000, 'counter' => true],
    ],
]);

it('refuses a setting it cannot take, and says where', function (array $settings, string $setting, FormDefinitionError $error): void {
    $refusal = formDefinitionRefusal(fn (): array => FieldKind::LongText->rules()->tidy($settings, 'fields.0.settings'));

    expect($refusal->path)->toBe("fields.0.settings.{$setting}")
        ->and($refusal->error)->toBe($error);
})->with([
    'a setting of another kind' => [['content' => 'free'], 'content', FormDefinitionError::SettingUnknown],
    'an unknown height' => [['rows' => 4], 'rows', FormDefinitionError::SettingInvalid],
    'more than a long text holds' => [['max_length' => 5001], 'max_length', FormDefinitionError::SettingOutOfRange],
    'a counter that is no yes or no' => [['counter' => 'yes'], 'counter', FormDefinitionError::SettingInvalid],
]);
