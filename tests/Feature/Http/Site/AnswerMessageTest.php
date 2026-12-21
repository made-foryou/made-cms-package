<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Http\Site\AnswerMessage;

it('says in Dutch why a field refuses an answer, without naming the field', function (AnswerRefusal $refusal, string $message): void {
    expect(AnswerMessage::of($refusal))->toBe($message);
})->with([
    [new AnswerRefusal(AnswerError::Empty), 'Vul dit veld in.'],
    [new AnswerRefusal(AnswerError::NothingSelected), 'Maak een keuze.'],
    [new AnswerRefusal(AnswerError::NothingChosen), 'Kies een van de mogelijkheden.'],
    [new AnswerRefusal(AnswerError::NotTicked), 'Zet het vinkje om verder te gaan.'],
    [new AnswerRefusal(AnswerError::TooLong, ['max' => 1000]), 'Gebruik hoogstens 1000 tekens.'],
    [new AnswerRefusal(AnswerError::PostcodeInvalid), 'Vul een postcode in, zoals 1234 AB.'],
    [new AnswerRefusal(AnswerError::UrlInvalid), 'Vul een webadres in, zoals https://example.org.'],
    [new AnswerRefusal(AnswerError::EmailInvalid), 'Vul een geldig e-mailadres in, zoals naam@example.org.'],
    [new AnswerRefusal(AnswerError::EmailsDiffer), 'De twee e-mailadressen zijn niet gelijk.'],
    [new AnswerRefusal(AnswerError::PhoneInvalid), 'Vul een telefoonnummer in, met alleen cijfers, spaties of een plus.'],
    [new AnswerRefusal(AnswerError::DutchPhoneInvalid), 'Vul een Nederlands telefoonnummer in, zoals 06 12345678.'],
    [new AnswerRefusal(AnswerError::NotANumber), 'Vul een getal in.'],
    [new AnswerRefusal(AnswerError::NotWhole), 'Vul een heel getal in.'],
    [new AnswerRefusal(AnswerError::ThousandsSeparator), 'Vul het getal in zonder punt, zoals 1000.'],
    [new AnswerRefusal(AnswerError::OutOfRange, ['min' => 2, 'max' => 60]), 'Vul een getal in van 2 tot en met 60.'],
    [new AnswerRefusal(AnswerError::OutOfRange, ['min' => 0.5]), 'Vul een getal in van 0,5 of hoger.'],
    [new AnswerRefusal(AnswerError::OutOfRange, ['max' => -2.25]), 'Vul een getal in van -2,25 of lager.'],
    [new AnswerRefusal(AnswerError::OutOfRange, ['min' => 0.000001]), 'Vul een getal in van 0,000001 of hoger.'],
    [new AnswerRefusal(AnswerError::DateInvalid), 'Vul een geldige datum in.'],
    [new AnswerRefusal(AnswerError::TooEarly, ['earliest' => 'today']), 'Kies vandaag of een latere dag.'],
    [new AnswerRefusal(AnswerError::TooEarly, ['earliest' => 'tomorrow']), 'Kies morgen of een latere dag.'],
    [new AnswerRefusal(AnswerError::TooEarly, ['earliest' => 'week']), 'Kies een dag over een week of later.'],
    [new AnswerRefusal(AnswerError::TooLate, ['latest' => 'today']), 'Kies vandaag of een eerdere dag.'],
    [new AnswerRefusal(AnswerError::TooLate, ['latest' => 'month']), 'Kies een dag binnen een maand.'],
    [new AnswerRefusal(AnswerError::TooLate, ['latest' => 'year']), 'Kies een dag binnen een jaar.'],
    [new AnswerRefusal(AnswerError::OtherMissing), 'Vul in wat je bedoelt bij Anders.'],
    [new AnswerRefusal(AnswerError::TooFewChosen, ['min' => 2]), 'Kies er minstens 2.'],
    [new AnswerRefusal(AnswerError::TooManyChosen, ['max' => 3]), 'Kies er hoogstens 3.'],
]);

it('says it in English, with a point before the decimals', function (AnswerRefusal $refusal, string $message): void {
    app()->setLocale('en');

    expect(AnswerMessage::of($refusal))->toBe($message);
})->with([
    [new AnswerRefusal(AnswerError::Empty), 'Please fill in this field.'],
    [new AnswerRefusal(AnswerError::ThousandsSeparator), 'Please enter the number without a point, like 1000.'],
    [new AnswerRefusal(AnswerError::OutOfRange, ['min' => 0.5, 'max' => 2]), 'Please enter a number from 0.5 to 2.'],
    [new AnswerRefusal(AnswerError::TooEarly, ['earliest' => 'week']), 'Please choose a day a week from now or later.'],
]);

it('has a sentence for every way a field refuses an answer', function (AnswerError $error): void {
    $parameters = ['max' => 3, 'min' => 1, 'earliest' => 'today', 'latest' => 'today'];

    expect(AnswerMessage::of(new AnswerRefusal($error, $parameters)))->not->toContain('made-cms-package::')
        ->and(AnswerMessage::of(new AnswerRefusal($error, $parameters)))->not->toMatch('/:[a-z]+/');
})->with(AnswerError::cases());
