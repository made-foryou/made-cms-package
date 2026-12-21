<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;

it('tidies its settings, with a default for each it leaves out', function (array $settings, array $tidied): void {
    expect(FieldKind::Select->rules()->tidy($settings, 'fields.0.settings'))->toBe($tidied);
})->with([
    'options' => [['options' => ['Via een lid', 'Via internet']], ['options' => ['Via een lid', 'Via internet'], 'placeholder' => null]],
    'with a text while nothing is chosen' => [
        ['options' => ['Via een lid'], 'placeholder' => ' Kies er een '],
        ['options' => ['Via een lid'], 'placeholder' => 'Kies er een'],
    ],
]);

it('refuses a setting it cannot take, and says where', function (array $settings, string $setting, FormDefinitionError $error): void {
    $refusal = formDefinitionRefusal(fn (): array => FieldKind::Select->rules()->tidy($settings, 'fields.0.settings'));

    expect($refusal->path)->toBe("fields.0.settings.{$setting}")
        ->and($refusal->error)->toBe($error);
})->with([
    'no options' => [[], 'options', FormDefinitionError::OptionsMissing],
    'an option twice' => [['options' => ['Via een lid', 'Via een lid']], 'options.1', FormDefinitionError::OptionRepeated],
    'a long text while nothing is chosen' => [['options' => ['Ja'], 'placeholder' => str_repeat('k', 101)], 'placeholder', FormDefinitionError::SettingTooLong],
    'something else' => [['options' => ['Ja'], 'other' => true], 'other', FormDefinitionError::SettingUnknown],
]);
