<?php

declare(strict_types=1);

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
