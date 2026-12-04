<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Made\CmsPackage\Content\Actions\CheckStripValues;
use Made\CmsPackage\Tests\Fixtures\Strips\Columns;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Hero;

/**
 * @return list<array<string, mixed>>
 */
function checkedButtons(): array
{
    return [['tekst' => 'Lid worden', 'gaat_naar' => ['url' => '/lid-worden']]];
}

it('gives every field of the type, a missing one from its default', function (): void {
    $values = CheckStripValues::run(new Hero, ['knoppen' => checkedButtons()]);

    expect(array_keys($values))->toBe(['label', 'kop', 'intro', 'tekst', 'actie', 'knoppen', 'foto'])
        ->and($values['kop'])->toBe('Welkom')
        ->and($values['label'])->toBeNull();
});

it('gives the values in their stored form', function (): void {
    $values = CheckStripValues::run(new Hero, [
        'kop' => 'TTV Merwestad',
        'tekst' => '<p>Wij <strong>spelen</strong>.</p><script>x</script>',
        'knoppen' => checkedButtons(),
    ]);

    /** @var list<array<string, mixed>> $knoppen */
    $knoppen = $values['knoppen'];

    expect($values['tekst'])->toBe('<p>Wij <strong>spelen</strong>.</p>')
        ->and($knoppen[0]['id'] ?? null)->toBeUuid();
});

it('drops values the type does not know', function (): void {
    $values = CheckStripValues::run(new Hero, ['kop' => 'TTV Merwestad', 'knoppen' => checkedButtons(), 'onbekend' => 'weg']);

    expect($values)->not->toHaveKey('onbekend');
});

it('refuses values that break the definition, keyed by the path of the field', function (): void {
    try {
        CheckStripValues::run(new Hero, ['kop' => null, 'knoppen' => [['tekst' => 'Ga', 'gaat_naar' => ['url' => '/'], 'stijl' => 'groot']]]);
        $this->fail('The values were accepted.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['kop', 'knoppen.0.stijl'])
            ->and($exception->errors()['kop'][0] ?? '')->toBe('Vul Kop in.');
    }
});

it('checks only the fields the choice shows and stores a hidden one as its default', function (): void {
    $values = CheckStripValues::run(new Columns, [
        'aantal' => '2',
        'kolom_1' => '<p>Eén</p>',
        'kolom_2' => '<p>Twee</p>',
        'kop_3' => ['text' => 'Drie', 'tag' => 'h1'],
        'kolom_3' => null,
        'leden_3' => 'veel',
    ]);

    expect($values)->toMatchArray([
        'aantal' => '2',
        'kolom_1' => '<p>Eén</p>',
        'kolom_2' => '<p>Twee</p>',
        'kop_3' => null,
        'kolom_3' => null,
        'foto_3' => null,
        'leden_3' => null,
    ]);
});

it('checks a field the choice shows', function (): void {
    try {
        CheckStripValues::run(new Columns, ['aantal' => '3', 'kolom_3' => null, 'leden_3' => 600]);
        $this->fail('The values were accepted.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['kolom_3', 'leden_3']);
    }
});

it('refuses a field an item shows, by the path and the label of that field', function (): void {
    try {
        CheckStripValues::run(new Columns, ['knoppen' => [
            ['tekst' => 'Lid worden', 'soort' => 'pagina', 'link' => ['url' => '/lid-worden']],
            ['tekst' => 'Schema', 'soort' => 'bestand', 'link' => ['url' => 'javascript:alert(1)']],
        ]]);
        $this->fail('The values were accepted.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['knoppen.1.bestand'])
            ->and($exception->errors()['knoppen.1.bestand'][0] ?? '')->toBe('Vul Bestand in.');
    }
});

it('wipes a hidden field in an item to its default', function (): void {
    $values = CheckStripValues::run(new Columns, ['knoppen' => [
        ['tekst' => 'Lid worden', 'soort' => 'pagina', 'link' => ['url' => '/lid-worden'], 'bestand' => 'geen bestand'],
    ]]);

    /** @var list<array<string, mixed>> $buttons */
    $buttons = $values['knoppen'];

    expect($buttons[0])->toMatchArray(['tekst' => 'Lid worden', 'soort' => 'pagina', 'link' => ['url' => '/lid-worden'], 'bestand' => null]);
});
