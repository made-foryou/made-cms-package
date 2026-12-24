<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Data\FieldParts;
use Made\CmsPackage\Forms\Data\TypedAnswer;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Kinds\ChoiceRules;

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

it('says what a field shows besides its input', function (FieldKind $kind, array $settings, FieldParts $parts): void {
    expect($kind->rules()->parts($kind->rules()->tidy($settings, 'settings')))->toEqual($parts);
})->with([
    'a short text' => [FieldKind::ShortText, ['placeholder' => 'Robin'], new FieldParts],
    'an e-mail address' => [FieldKind::Email, [], new FieldParts],
    'an e-mail address asked twice' => [FieldKind::Email, ['confirm' => true], new FieldParts(twice: true)],
    'a number with its word' => [FieldKind::Number, ['unit' => 'personen'], new FieldParts(unit: 'personen')],
    'a long text that counts' => [FieldKind::LongText, ['max_length' => 500, 'counter' => true], new FieldParts(counted: 500)],
    'a long text that counts without a limit of its own' => [FieldKind::LongText, ['counter' => true], new FieldParts],
    'a long text that does not count' => [FieldKind::LongText, ['max_length' => 500], new FieldParts],
    'a choice' => [FieldKind::Choice, ['options' => ['Ja', 'Nee']], new FieldParts(options: ['Ja', 'Nee'])],
    'a choice of something else too' => [FieldKind::Choice, ['options' => ['Ja'], 'other' => true], new FieldParts(options: ['Ja'], other: true)],
    'choices' => [FieldKind::Choices, ['options' => ['Ja', 'Nee']], new FieldParts(options: ['Ja', 'Nee'])],
    'a select' => [FieldKind::Select, ['options' => ['Ja'], 'placeholder' => 'Kies'], new FieldParts(options: ['Ja'], placeholder: 'Kies')],
    'a checkbox' => [FieldKind::Checkbox, ['link' => 7], new FieldParts(linkId: 7)],
]);

it('reads what a visitor typed, whether or not the field takes it', function (FieldKind $kind, mixed $sent, TypedAnswer $typed): void {
    expect($kind->rules()->typed($sent))->toEqual($typed);
})->with([
    'a text' => [FieldKind::ShortText, ' Robin ', new TypedAnswer(text: 'Robin')],
    'a text with its lines' => [FieldKind::LongText, "Hallo\r\nRobin", new TypedAnswer(text: "Hallo\nRobin")],
    'a number from json' => [FieldKind::Number, 12, new TypedAnswer(text: '12')],
    'a list for a text' => [FieldKind::ShortText, ['Robin'], new TypedAnswer],
    'an address asked once' => [FieldKind::Email, 'robin@', new TypedAnswer(text: 'robin@')],
    'an address asked twice' => [FieldKind::Email, ['address' => 'robin@example.org', 'again' => 'rob@example.org'], new TypedAnswer(text: 'robin@example.org', again: 'rob@example.org')],
    'an option' => [FieldKind::Choice, 'Ja', new TypedAnswer(chosen: ['Ja'])],
    'something else' => [FieldKind::Choice, ['option' => ChoiceRules::OTHER, 'other' => 'Misschien'], new TypedAnswer(other: 'Misschien', chosen: [ChoiceRules::OTHER])],
    'something else, written down without choosing it' => [FieldKind::Choice, ['other' => 'Misschien'], new TypedAnswer(other: 'Misschien', chosen: [ChoiceRules::OTHER])],
    'an option, with something else written down too' => [FieldKind::Choice, ['option' => 'Ja', 'other' => 'Misschien'], new TypedAnswer(other: 'Misschien', chosen: ['Ja'])],
    'options ticked' => [FieldKind::Choices, ['Ja', ['x'], '', 'Nee'], new TypedAnswer(chosen: ['Ja', 'Nee'])],
    'an option selected' => [FieldKind::Select, 'Ja', new TypedAnswer(chosen: ['Ja'])],
    'a ticked box' => [FieldKind::Checkbox, 'on', new TypedAnswer(ticked: true)],
    'a box left empty' => [FieldKind::Checkbox, null, new TypedAnswer],
]);

it('reads nothing where nothing was sent', function (FieldKind $kind): void {
    expect($kind->rules()->typed(null))->toEqual(new TypedAnswer);
})->with(FieldKind::cases());
