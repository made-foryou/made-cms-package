<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Made\CmsPackage\Content\Strips\Fields\Number;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;

it('is a whole number without limits or units by default', function (): void {
    $number = Number::make('leden');

    expect($number->type())->toBe('number')
        ->and($number->getMin())->toBeNull()
        ->and($number->getMax())->toBeNull()
        ->and($number->describe())->toBe([
            'key' => 'leden',
            'type' => 'number',
            'label' => 'Leden',
            'hint' => null,
            'required' => false,
            'default' => null,
            'show_when' => null,
            'min' => null,
            'max' => null,
            'prefix' => null,
            'suffix' => null,
        ]);
});

it('returns a changed copy for its limits and units and leaves the original untouched', function (): void {
    $number = Number::make('leden');
    $changed = $number->min(0)->max(500)->prefix('ca.')->suffix('leden');

    expect($number->describe())->toMatchArray(['min' => null, 'max' => null, 'prefix' => null, 'suffix' => null])
        ->and($changed->getMin())->toBe(0)
        ->and($changed->getMax())->toBe(500)
        ->and($changed->describe())->toMatchArray(['min' => 0, 'max' => 500, 'prefix' => 'ca.', 'suffix' => 'leden']);
});

it('validates a whole number within its limits', function (): void {
    expect(Number::make('leden')->rules('leden'))->toBe(['leden' => ['nullable', 'integer']])
        ->and(Number::make('leden')->required()->min(0)->max(500)->rules('leden'))->toBe(['leden' => ['required', 'integer', 'min:0', 'max:500']])
        ->and(Number::make('jaar')->max(2100)->rules('jaar'))->toBe(['jaar' => ['nullable', 'integer', 'max:2100']]);
});

it('says what is wrong with a number in the language of the CMS', function (string $locale, mixed $value, ?string $message): void {
    app()->setLocale($locale);
    $type = new InlineStripType('contributie', [Number::make('leden')->required()->min(1)->max(500)]);

    $errors = Validator::make(['leden' => $value], $type->rules(), $type->messages(), $type->attributes())->errors();

    expect($errors->first('leden') ?: null)->toBe($message);
})->with([
    'a number' => ['nl', 120, null],
    'a number as text' => ['nl', '120', null],
    'no number' => ['nl', null, 'Vul Leden in.'],
    'text' => ['nl', 'veel', 'Vul bij Leden een heel getal in.'],
    'a fraction' => ['nl', 12.5, 'Vul bij Leden een heel getal in.'],
    'a fraction as text' => ['nl', '12,5', 'Vul bij Leden een heel getal in.'],
    'too low' => ['nl', 0, 'Leden moet minstens 1 zijn.'],
    'too high' => ['nl', 501, 'Leden mag hoogstens 500 zijn.'],
    'text in English' => ['en', 'veel', 'Fill in a whole number for Leden.'],
    'too low in English' => ['en', 0, 'Leden must be at least 1.'],
    'too high in English' => ['en', 501, 'Leden may be at most 500.'],
]);

it('stores and renders a whole number, and reads one from a text that is exactly a number', function (mixed $value, ?int $number): void {
    $field = Number::make('leden');

    expect($field->normalize($value))->toBe($number)
        ->and($field->render($value))->toBe($number);
})->with([
    'a number' => [120, 120],
    'a negative number' => [-4, -4],
    'zero' => [0, 0],
    'a whole fraction' => [120.0, 120],
    'a fraction' => [12.5, null],
    'a number as text' => ['850', 850],
    'a number with spaces' => [' 850 ', 850],
    'a number with a sign' => ['+5', 5],
    'a negative number as text' => ['-5', -5],
    'a number with a leading zero' => ['060', 60],
    'only zeros' => ['000', 0],
    'a number with a dot' => ['1.850', null],
    'a number with a comma' => ['12,5', null],
    'a number with a unit' => ['€ 1850', null],
    'a number with a plus' => ['60+', null],
    'a number too big' => ['99999999999999999999', null],
    'empty text' => ['', null],
    'nothing' => [null, null],
    'true' => [true, null],
    'a list' => [[120], null],
]);

it('sums up its number with its units, without separating the thousands', function (Number $field, mixed $value, ?string $summary): void {
    expect($field->summary($value))->toBe($summary);
})->with([
    'a number' => [Number::make('jaar'), 2026, '2026'],
    'with units' => [Number::make('prijs')->prefix('€')->suffix('excl. btw'), 850, '€ 850 excl. btw'],
    'a number as text' => [Number::make('leden')->suffix('leden'), '120', '120 leden'],
    'no number' => [Number::make('leden')->suffix('leden'), null, null],
    'not a number' => [Number::make('leden'), '60+', null],
]);
