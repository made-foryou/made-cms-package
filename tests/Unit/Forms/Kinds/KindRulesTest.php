<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Enums\FieldKind;

it('reads an answer as one text, in the language of the moment', function (FieldKind $kind, mixed $answer, array $settings, ?string $text): void {
    expect($kind->rules()->text($answer, $kind->rules()->tidy($settings, 'settings')))->toBe($text);
})->with([
    'a short text' => [FieldKind::ShortText, 'R. Bakker', [], 'R. Bakker'],
    'a long text, with its lines' => [FieldKind::LongText, "Is de zaal vrij?\nGroet, Rob", [], "Is de zaal vrij?\nGroet, Rob"],
    'an e-mail address' => [FieldKind::Email, 'r.bakker@example.com', [], 'r.bakker@example.com'],
    'a phone number' => [FieldKind::Phone, '06 12345678', [], '06 12345678'],
    'a whole number with its word' => [FieldKind::Number, 40, ['unit' => 'personen'], '40 personen'],
    'a broken number with the decimal sign of the language' => [FieldKind::Number, 2.5, ['whole' => false], '2,5'],
    'a small broken number' => [FieldKind::Number, 0.000001, ['whole' => false], '0,000001'],
    'a day' => [FieldKind::Date, '2027-03-11', [], '11 maart 2027'],
    'an option' => [FieldKind::Choice, 'Vergadering', ['options' => ['Vergadering', 'Feest']], 'Vergadering'],
    'something else' => [FieldKind::Choice, ['other' => 'Bruiloft'], ['options' => ['Vergadering', 'Feest'], 'other' => true], 'Anders: Bruiloft'],
    'options ticked' => [FieldKind::Choices, ['Koffie', 'Lunch'], ['options' => ['Koffie', 'Lunch', 'Borrel']], 'Koffie, Lunch'],
    'an option selected' => [FieldKind::Select, 'Rotterdam', ['options' => ['Rotterdam', 'Utrecht']], 'Rotterdam'],
    'a ticked box' => [FieldKind::Checkbox, true, [], 'Ja'],
    'a box left empty' => [FieldKind::Checkbox, null, [], 'Nee'],
]);

it('reads nothing for a field left empty', function (FieldKind $kind): void {
    expect($kind->rules()->text(null, []))->toBeNull();
})->with(array_values(array_filter(FieldKind::cases(), fn (FieldKind $kind): bool => $kind !== FieldKind::Checkbox)));

it('reads nothing for an answer of another shape than the kind keeps', function (FieldKind $kind, mixed $answer): void {
    expect($kind->rules()->text($answer, []))->toBeNull();
})->with([
    'a list as a text' => [FieldKind::ShortText, ['R. Bakker']],
    'a text as a number' => [FieldKind::Number, 'veertig'],
    'no day' => [FieldKind::Date, '11 maart'],
    'a number as choices' => [FieldKind::Choices, 3],
    'something else without words' => [FieldKind::Choice, ['other' => 3]],
]);

it('reads in English when the moment is English', function (): void {
    app()->setLocale('en');

    expect(FieldKind::Date->rules()->text('2027-03-11', []))->toBe('11 March 2027')
        ->and(FieldKind::Number->rules()->text(2.5, []))->toBe('2.5')
        ->and(FieldKind::Checkbox->rules()->text(true, []))->toBe('Yes')
        ->and(FieldKind::Choice->rules()->text(['other' => 'Wedding'], []))->toBe('Other: Wedding');
});
