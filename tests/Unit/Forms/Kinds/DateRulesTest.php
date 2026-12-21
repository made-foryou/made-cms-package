<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\EarliestDay;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;

it('tidies its settings, with a default for each it leaves out', function (array $settings, array $tidied): void {
    expect(FieldKind::Date->rules()->tidy($settings, 'fields.0.settings'))->toBe($tidied);
})->with([
    'nothing' => [[], ['earliest' => null, 'latest' => null]],
    'from tomorrow, within a year' => [['earliest' => EarliestDay::Tomorrow, 'latest' => 'year'], ['earliest' => 'tomorrow', 'latest' => 'year']],
    'only today' => [['earliest' => 'today', 'latest' => 'today'], ['earliest' => 'today', 'latest' => 'today']],
    'empty as none' => [['earliest' => '', 'latest' => null], ['earliest' => null, 'latest' => null]],
]);

it('refuses a setting it cannot take, and says where', function (array $settings, string $setting, FormDefinitionError $error): void {
    $refusal = formDefinitionRefusal(fn (): array => FieldKind::Date->rules()->tidy($settings, 'fields.0.settings'));

    expect($refusal->path)->toBe("fields.0.settings.{$setting}")
        ->and($refusal->error)->toBe($error);
})->with([
    'a setting of another kind' => [['min' => 1], 'min', FormDefinitionError::SettingUnknown],
    'an unknown earliest day' => [['earliest' => 'yesterday'], 'earliest', FormDefinitionError::SettingInvalid],
    'an unknown latest day' => [['latest' => 'week'], 'latest', FormDefinitionError::SettingInvalid],
    'from tomorrow until today' => [['earliest' => 'tomorrow', 'latest' => 'today'], 'latest', FormDefinitionError::RangeReversed],
    'from next week until today' => [['earliest' => 'week', 'latest' => 'today'], 'latest', FormDefinitionError::RangeReversed],
]);
