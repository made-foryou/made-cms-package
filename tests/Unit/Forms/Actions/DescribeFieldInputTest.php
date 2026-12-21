<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Actions\DescribeFieldInput;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Enums\FieldKind;

it('gives the attributes a browser needs to mirror a field, with days counted from today', function (FieldKind $kind, bool $required, array $settings, array $attributes): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-10 14:00'));
    $field = new FieldDefinition($kind, 'Veld', required: $required, settings: $kind->rules()->tidy($settings, 'settings'));

    expect(DescribeFieldInput::run($field))->toBe($attributes);
})->with([
    'a free text' => [FieldKind::ShortText, false, [], ['type' => 'text', 'maxlength' => 255]],
    'a required name with an example' => [FieldKind::ShortText, true, ['content' => 'name', 'placeholder' => 'Jan de Vries'], ['type' => 'text', 'maxlength' => 255, 'autocomplete' => 'name', 'placeholder' => 'Jan de Vries', 'required' => true]],
    'a postcode of at most 7 characters' => [FieldKind::ShortText, false, ['content' => 'postal_code', 'max_length' => 7], ['type' => 'text', 'maxlength' => 7, 'autocomplete' => 'postal-code']],
    'a web address, which may leave out its start' => [FieldKind::ShortText, false, ['content' => 'url'], ['type' => 'text', 'maxlength' => 255, 'autocomplete' => 'url', 'inputmode' => 'url']],
    'a long text' => [FieldKind::LongText, false, [], ['rows' => 5, 'maxlength' => 5000]],
    'a small long text of at most 1000 characters' => [FieldKind::LongText, true, ['rows' => 'small', 'max_length' => 1000], ['rows' => 3, 'maxlength' => 1000, 'required' => true]],
    'an email address' => [FieldKind::Email, false, [], ['type' => 'email', 'maxlength' => 254, 'autocomplete' => 'email']],
    'a phone number' => [FieldKind::Phone, false, [], ['type' => 'tel', 'autocomplete' => 'tel']],
    'a whole number, which may have a comma' => [FieldKind::Number, false, [], ['type' => 'text', 'inputmode' => 'numeric']],
    'a broken number' => [FieldKind::Number, true, ['whole' => false], ['type' => 'text', 'inputmode' => 'decimal', 'required' => true]],
    'any day' => [FieldKind::Date, false, [], ['type' => 'date']],
    'a day from tomorrow, within a month' => [FieldKind::Date, false, ['earliest' => 'tomorrow', 'latest' => 'month'], ['type' => 'date', 'min' => '2027-03-11', 'max' => '2027-04-10']],
    'a day from a week, within a year' => [FieldKind::Date, false, ['earliest' => 'week', 'latest' => 'year'], ['type' => 'date', 'min' => '2027-03-17', 'max' => '2028-03-10']],
    'a required choice' => [FieldKind::Choice, true, ['options' => ['Ja', 'Nee']], ['required' => true]],
    'required choices, of which none must be ticked by itself' => [FieldKind::Choices, true, ['options' => ['Ja', 'Nee']], []],
    'a required select' => [FieldKind::Select, true, ['options' => ['Ja', 'Nee']], ['required' => true]],
    'a checkbox' => [FieldKind::Checkbox, false, [], []],
]);
