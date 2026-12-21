<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;

it('tidies its settings, with a default for each it leaves out', function (array $settings, array $tidied): void {
    expect(FieldKind::Checkbox->rules()->tidy($settings, 'fields.0.settings'))->toBe($tidied);
})->with([
    'no link' => [[], ['link' => null]],
    'a link' => [['link' => 12], ['link' => 12]],
    'a link as text' => [['link' => '12'], ['link' => 12]],
]);

it('refuses a setting it cannot take, and says where', function (array $settings, string $setting, FormDefinitionError $error): void {
    $refusal = formDefinitionRefusal(fn (): array => FieldKind::Checkbox->rules()->tidy($settings, 'fields.0.settings'));

    expect($refusal->path)->toBe("fields.0.settings.{$setting}")
        ->and($refusal->error)->toBe($error);
})->with([
    'a link that is no destination' => [['link' => 'https://example.org/privacy'], 'link', FormDefinitionError::SettingInvalid],
    'a link to no destination' => [['link' => 0], 'link', FormDefinitionError::SettingInvalid],
    'a setting of another kind' => [['options' => ['Ja']], 'options', FormDefinitionError::SettingUnknown],
]);
