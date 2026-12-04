<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Made\CmsPackage\Content\Strips\Fields\Money;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;

it('is an amount in euros with cents and without limits by default', function (): void {
    app()->setLocale('nl');
    $money = Money::make('prijs');

    expect($money->type())->toBe('money')
        ->and($money->getMin())->toBeNull()
        ->and($money->getMax())->toBeNull()
        ->and($money->getCurrency())->toBe('EUR')
        ->and($money->hasCents())->toBeTrue()
        ->and($money->describe())->toBe([
            'key' => 'prijs',
            'type' => 'money',
            'label' => 'Prijs',
            'hint' => null,
            'required' => false,
            'default' => null,
            'show_when' => null,
            'min' => null,
            'max' => null,
            'cents' => true,
            'currency' => 'EUR',
            'prefix' => '€',
            'suffix' => null,
            'decimal_separator' => ',',
            'thousands_separator' => '.',
        ]);
});

it('returns a changed copy for its limits, cents, currency and units and leaves the original untouched', function (): void {
    $money = Money::make('prijs');
    $changed = $money->min(10)->max(2500.5)->withoutCents()->currency('USD')->suffix('per jaar');

    expect($money->describe())->toMatchArray(['min' => null, 'max' => null, 'cents' => true, 'currency' => 'EUR', 'prefix' => '€', 'suffix' => null])
        ->and($changed->getMin())->toBe(1000)
        ->and($changed->getMax())->toBe(250050)
        ->and($changed->hasCents())->toBeFalse()
        ->and($changed->getCurrency())->toBe('USD')
        ->and($changed->describe())->toMatchArray(['min' => 1000, 'max' => 250050, 'cents' => false, 'currency' => 'USD', 'prefix' => 'USD', 'suffix' => 'per jaar'])
        ->and($changed->withoutCents(false)->hasCents())->toBeTrue()
        ->and($changed->prefix('$')->describe()['prefix'])->toBe('$')
        ->and($money->prefix('')->describe()['prefix'])->toBeNull();
});

it('hands the panel the separators of the language of the CMS', function (): void {
    app()->setLocale('en');

    expect(Money::make('prijs')->describe())->toMatchArray(['decimal_separator' => '.', 'thousands_separator' => ',']);
});

it('says what is wrong with an amount in the language of the CMS', function (string $locale, Money $field, mixed $value, ?string $message): void {
    app()->setLocale($locale);
    $type = new InlineStripType('contributie', [$field]);

    $errors = Validator::make(['prijs' => $value], $type->rules(), $type->messages(), $type->attributes())->errors();

    expect($errors->first('prijs') ?: null)->toBe($message);
})->with([
    'whole euros' => ['nl', Money::make('prijs'), '1850', null],
    'euros and cents' => ['nl', Money::make('prijs'), '1850,50', null],
    'cents with a dot' => ['nl', Money::make('prijs'), '1850.5', null],
    'a stored amount' => ['nl', Money::make('prijs'), ['cents' => 185050, 'currency' => 'EUR'], null],
    'whole euros as a number' => ['nl', Money::make('prijs'), 1850, null],
    'nothing, not required' => ['nl', Money::make('prijs'), null, null],
    'nothing, required' => ['nl', Money::make('prijs')->required(), null, 'Vul Prijs in.'],
    'text' => ['nl', Money::make('prijs'), 'gratis', 'Vul bij Prijs een bedrag in, zoals 1850 of 1850,50.'],
    'a dot between the thousands' => ['nl', Money::make('prijs'), '1.850', 'Vul bij Prijs een bedrag in, zoals 1850 of 1850,50.'],
    'three decimals' => ['nl', Money::make('prijs'), '18,505', 'Vul bij Prijs een bedrag in, zoals 1850 of 1850,50.'],
    'a currency sign' => ['nl', Money::make('prijs'), '€ 1850', 'Vul bij Prijs een bedrag in, zoals 1850 of 1850,50.'],
    'a stored amount without cents' => ['nl', Money::make('prijs'), ['currency' => 'EUR'], 'Vul bij Prijs een bedrag in, zoals 1850 of 1850,50.'],
    'cents without cents' => ['nl', Money::make('prijs')->withoutCents(), '1850,50', 'Vul bij Prijs een bedrag zonder centen in.'],
    'zero cents without cents' => ['nl', Money::make('prijs')->withoutCents(), '1850,00', null],
    'too low' => ['nl', Money::make('prijs')->min(12.5), '12,49', 'Prijs moet minstens € 12,50 zijn.'],
    'too high' => ['nl', Money::make('prijs')->max(2500)->suffix('per jaar'), '2500,01', 'Prijs mag hoogstens € 2.500 zijn.'],
    'text in English' => ['en', Money::make('prijs'), 'gratis', 'Fill in an amount for Prijs, such as 1850 or 1850.50.'],
    'cents in English' => ['en', Money::make('prijs')->withoutCents(), '1850.50', 'Fill in an amount without cents for Prijs.'],
    'too high in English' => ['en', Money::make('prijs')->max(2500), '2500.01', 'Prijs may be at most € 2,500.'],
]);

it('stores and renders an amount in cents with its currency, and reads one from a text that is exactly an amount', function (mixed $value, ?int $cents): void {
    $field = Money::make('prijs');
    $amount = $cents === null ? null : ['cents' => $cents, 'currency' => 'EUR'];

    expect($field->normalize($value))->toBe($amount)
        ->and($field->render($value))->toBe($amount);
})->with([
    'a stored amount' => [['cents' => 185050, 'currency' => 'EUR'], 185050],
    'a stored amount in another order' => [['currency' => 'EUR', 'cents' => 185050], 185050],
    'a stored amount without its currency' => [['cents' => 99], 99],
    'a stored amount with cents as text' => [['cents' => '99'], null],
    'whole euros as a number' => [1850, 185000],
    'a negative number' => [-5, -500],
    'euros and cents as a number' => [1850.5, 185050],
    'whole euros' => ['1850', 185000],
    'euros with spaces' => [' 1850 ', 185000],
    'euros and cents' => ['1850,50', 185050],
    'one decimal' => ['1850,5', 185050],
    'a dot for the cents' => ['1850.05', 185005],
    'a negative amount' => ['-12,50', -1250],
    'a leading zero' => ['0,99', 99],
    'a dot between the thousands' => ['1.850', null],
    'three decimals' => ['18,505', null],
    'a currency sign' => ['€ 1850', null],
    'a dash for no cents' => ['1850,-', null],
    'an amount too big' => ['1000000000000000', null],
    'empty text' => ['', null],
    'nothing' => [null, null],
    'true' => [true, null],
]);

it('stores and renders an amount in the currency of the field', function (): void {
    expect(Money::make('prijs')->currency('USD')->normalize(['cents' => 500, 'currency' => 'EUR']))->toBe(['cents' => 500, 'currency' => 'USD'])
        ->and(Money::make('prijs')->currency('USD')->render('5'))->toBe(['cents' => 500, 'currency' => 'USD']);
});

it('sums up its amount with its units, the thousands and cents as the language of the CMS writes them', function (string $locale, Money $field, mixed $value, ?string $summary): void {
    app()->setLocale($locale);

    expect($field->summary($value))->toBe($summary);
})->with([
    'euros and cents' => ['nl', Money::make('prijs'), ['cents' => 185050], '€ 1.850,50'],
    'whole euros' => ['nl', Money::make('prijs'), ['cents' => 185000], '€ 1.850'],
    'a few cents' => ['nl', Money::make('prijs'), ['cents' => 5], '€ 0,05'],
    'a negative amount' => ['nl', Money::make('prijs'), ['cents' => -123456], '€ -1.234,56'],
    'a million' => ['nl', Money::make('prijs'), ['cents' => 100000000], '€ 1.000.000'],
    'with a suffix' => ['nl', Money::make('prijs')->suffix('per jaar'), '27,50', '€ 27,50 per jaar'],
    'without a prefix' => ['nl', Money::make('prijs')->prefix('')->suffix('euro'), '27', '27 euro'],
    'in English' => ['en', Money::make('prijs'), ['cents' => 185050], '€ 1,850.50'],
    'nothing' => ['nl', Money::make('prijs'), null, null],
    'no amount' => ['nl', Money::make('prijs'), 'gratis', null],
]);
