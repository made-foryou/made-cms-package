<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\AnswerError;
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

it('takes a day, counted from today, Wednesday 10 March 2027', function (mixed $sent, array $settings, ?string $answer): void {
    expect(takenAnswer(FieldKind::Date, $sent, $settings))->toBe($answer);
})->with([
    'as a browser sends it' => ['2027-03-10', [], '2027-03-10'],
    'as people write it' => ['10-03-2027', [], '2027-03-10'],
    'short, with slashes' => ['1/3/2027', [], '2027-03-01'],
    'long ago' => ['1970-01-01', [], '1970-01-01'],
    'nothing' => ['', [], null],
    'today, from today' => ['2027-03-10', ['earliest' => 'today'], '2027-03-10'],
    'tomorrow, from tomorrow' => ['2027-03-11', ['earliest' => 'tomorrow'], '2027-03-11'],
    'in a week, from a week' => ['2027-03-17', ['earliest' => 'week'], '2027-03-17'],
    'today, until today' => ['2027-03-10', ['latest' => 'today'], '2027-03-10'],
    'in a month, within a month' => ['2027-04-10', ['latest' => 'month'], '2027-04-10'],
    'in a year, within a year' => ['2028-03-10', ['latest' => 'year'], '2028-03-10'],
]);

it('refuses an answer it cannot take', function (mixed $sent, array $settings, AnswerError $error, array $parameters): void {
    $refusal = answerRefusal(FieldKind::Date, $sent, $settings);

    expect([$refusal->error, $refusal->parameters])->toBe([$error, $parameters]);
})->with([
    'nothing, while it is required' => [null, [], AnswerError::Empty, []],
    'a day that does not exist' => ['31-02-2027', [], AnswerError::DateInvalid, []],
    'a word' => ['morgen', [], AnswerError::DateInvalid, []],
    'yesterday, from today' => ['2027-03-09', ['earliest' => 'today'], AnswerError::TooEarly, ['earliest' => 'today']],
    'today, from tomorrow' => ['2027-03-10', ['earliest' => 'tomorrow'], AnswerError::TooEarly, ['earliest' => 'tomorrow']],
    'in six days, from a week' => ['2027-03-16', ['earliest' => 'week'], AnswerError::TooEarly, ['earliest' => 'week']],
    'tomorrow, until today' => ['2027-03-11', ['latest' => 'today'], AnswerError::TooLate, ['latest' => 'today']],
    'after a month, within a month' => ['2027-04-11', ['latest' => 'month'], AnswerError::TooLate, ['latest' => 'month']],
    'after a year, within a year' => ['2028-03-11', ['latest' => 'year'], AnswerError::TooLate, ['latest' => 'year']],
]);
