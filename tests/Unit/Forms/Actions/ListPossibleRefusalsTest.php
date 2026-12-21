<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Actions\ListPossibleRefusals;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FieldKind;

it('lists what a visitor may read under a field, the refusal of an empty required field first', function (FieldKind $kind, bool $required, array $settings, array $refusals): void {
    $field = new FieldDefinition($kind, 'Veld', required: $required, settings: $kind->rules()->tidy($settings, 'settings'));

    expect(ListPossibleRefusals::run($field))->toEqual($refusals);
})->with([
    'a free text that is not required' => [FieldKind::ShortText, false, [], []],
    'a required free text' => [FieldKind::ShortText, true, [], [new AnswerRefusal(AnswerError::Empty)]],
    'a postcode of at most 7 characters' => [FieldKind::ShortText, true, ['content' => 'postal_code', 'max_length' => 7], [
        new AnswerRefusal(AnswerError::Empty),
        new AnswerRefusal(AnswerError::PostcodeInvalid),
        new AnswerRefusal(AnswerError::TooLong, ['max' => 7]),
    ]],
    'a web address' => [FieldKind::ShortText, false, ['content' => 'url'], [new AnswerRefusal(AnswerError::UrlInvalid)]],
    'a long text without a limit of its own' => [FieldKind::LongText, false, [], []],
    'a long text of at most 1000 characters' => [FieldKind::LongText, false, ['max_length' => 1000], [new AnswerRefusal(AnswerError::TooLong, ['max' => 1000])]],
    'an email address' => [FieldKind::Email, false, [], [new AnswerRefusal(AnswerError::EmailInvalid)]],
    'an email address asked twice' => [FieldKind::Email, true, ['confirm' => true], [
        new AnswerRefusal(AnswerError::Empty),
        new AnswerRefusal(AnswerError::EmailInvalid),
        new AnswerRefusal(AnswerError::EmailsDiffer),
    ]],
    'a phone number' => [FieldKind::Phone, false, [], [new AnswerRefusal(AnswerError::PhoneInvalid)]],
    'a Dutch phone number' => [FieldKind::Phone, false, ['dutch_only' => true], [new AnswerRefusal(AnswerError::DutchPhoneInvalid)]],
    'a whole number' => [FieldKind::Number, false, [], [
        new AnswerRefusal(AnswerError::NotWhole),
        new AnswerRefusal(AnswerError::ThousandsSeparator),
    ]],
    'a number from 2 to 60' => [FieldKind::Number, false, ['min' => 2, 'max' => 60], [
        new AnswerRefusal(AnswerError::NotWhole),
        new AnswerRefusal(AnswerError::ThousandsSeparator),
        new AnswerRefusal(AnswerError::OutOfRange, ['min' => 2, 'max' => 60]),
    ]],
    'a broken number of at most 2,5' => [FieldKind::Number, false, ['max' => 2.5, 'whole' => false], [
        new AnswerRefusal(AnswerError::NotANumber),
        new AnswerRefusal(AnswerError::ThousandsSeparator),
        new AnswerRefusal(AnswerError::OutOfRange, ['max' => 2.5]),
    ]],
    'any day' => [FieldKind::Date, false, [], []],
    'a day from tomorrow, within a year' => [FieldKind::Date, true, ['earliest' => 'tomorrow', 'latest' => 'year'], [
        new AnswerRefusal(AnswerError::Empty),
        new AnswerRefusal(AnswerError::TooEarly, ['earliest' => 'tomorrow']),
        new AnswerRefusal(AnswerError::TooLate, ['latest' => 'year']),
    ]],
    'a required choice with something else' => [FieldKind::Choice, true, ['options' => ['Ja'], 'other' => true], [
        new AnswerRefusal(AnswerError::NothingChosen),
        new AnswerRefusal(AnswerError::OtherMissing),
    ]],
    'from 2 to 3 choices' => [FieldKind::Choices, false, ['options' => ['Koffie', 'Thee', 'Water'], 'min_choices' => 2, 'max_choices' => 3], [
        new AnswerRefusal(AnswerError::TooFewChosen, ['min' => 2]),
        new AnswerRefusal(AnswerError::TooManyChosen, ['max' => 3]),
    ]],
    'at least 2 choices, while it is required' => [FieldKind::Choices, true, ['options' => ['Koffie', 'Thee'], 'min_choices' => 2], [
        new AnswerRefusal(AnswerError::TooFewChosen, ['min' => 2]),
    ]],
    'a required select' => [FieldKind::Select, true, ['options' => ['Ja']], [new AnswerRefusal(AnswerError::NothingSelected)]],
    'a required checkbox' => [FieldKind::Checkbox, true, [], [new AnswerRefusal(AnswerError::NotTicked)]],
]);
