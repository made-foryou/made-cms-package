<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Strips\Fields\Choice;
use Made\CmsPackage\Content\Strips\Fields\Field;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\ShownFields;
use Made\CmsPackage\Tests\Fixtures\Strips\ButtonStyle;

/**
 * @return list<Field>
 */
function columnFields(): array
{
    return [
        Text::make('kop'),
        Choice::make('aantal', ['1', '2', '3'])->default('2'),
        RichText::make('kolom_1'),
        RichText::make('kolom_2')->showWhen('aantal', ['2', '3']),
        RichText::make('kolom_3')->showWhen('aantal', '3'),
    ];
}

it('shows the fields without a choice and those whose choice has one of their values', function (array $values, array $shown): void {
    expect(array_keys(ShownFields::keys(columnFields(), $values)))->toBe($shown);
})->with([
    'one column' => [['aantal' => '1'], ['kop', 'aantal', 'kolom_1']],
    'two columns' => [['aantal' => '2'], ['kop', 'aantal', 'kolom_1', 'kolom_2']],
    'three columns' => [['aantal' => '3'], ['kop', 'aantal', 'kolom_1', 'kolom_2', 'kolom_3']],
    'a missing choice by its default' => [[], ['kop', 'aantal', 'kolom_1', 'kolom_2']],
    'no choice' => [['aantal' => null], ['kop', 'aantal', 'kolom_1']],
    'a value that is no option' => [['aantal' => '4'], ['kop', 'aantal', 'kolom_1']],
    'a value that is no text' => [['aantal' => ['3']], ['kop', 'aantal', 'kolom_1']],
]);

it('compares a number and a case of an enum as their text', function (): void {
    $fields = [
        Choice::make('aantal', ['1', '2', '3'])->default(3),
        Choice::make('stijl', ButtonStyle::class)->default(ButtonStyle::Secondary),
        Text::make('kolom_3')->showWhen('aantal', 3),
        Text::make('toelichting')->showWhen('stijl', ButtonStyle::Secondary),
    ];

    expect(array_keys(ShownFields::keys($fields, [])))->toBe(['aantal', 'stijl', 'kolom_3', 'toelichting'])
        ->and(array_keys(ShownFields::keys($fields, ['aantal' => 3, 'stijl' => 'primary'])))->toBe(['aantal', 'stijl', 'kolom_3']);
});

it('hides the fields of a choice that is hidden itself', function (): void {
    $fields = [
        Choice::make('aantal', ['1', '2', '3']),
        Choice::make('soort', ['tekst' => 'Tekst', 'foto' => 'Foto'])->showWhen('aantal', '3'),
        Text::make('bijschrift')->showWhen('soort', 'foto'),
    ];

    expect(array_keys(ShownFields::keys($fields, ['aantal' => '3', 'soort' => 'foto'])))->toBe(['aantal', 'soort', 'bijschrift'])
        ->and(array_keys(ShownFields::keys($fields, ['aantal' => '2', 'soort' => 'foto'])))->toBe(['aantal']);
});

it('hides a field whose choice is not above it', function (): void {
    $fields = [
        Text::make('kolom_3')->showWhen('aantal', '3'),
        Choice::make('aantal', ['1', '2', '3']),
    ];

    expect(array_keys(ShownFields::keys($fields, ['aantal' => '3'])))->toBe(['aantal']);
});
