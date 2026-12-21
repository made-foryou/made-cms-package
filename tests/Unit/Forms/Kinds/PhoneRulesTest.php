<?php

declare(strict_types=1);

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
