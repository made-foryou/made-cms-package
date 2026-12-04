<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Exceptions\DuplicateStripType;
use Made\CmsPackage\Content\Exceptions\InvalidStripType;
use Made\CmsPackage\Content\Exceptions\UnknownStripType;
use Made\CmsPackage\Content\Strips\Fields\Choice;
use Made\CmsPackage\Content\Strips\Fields\Field;
use Made\CmsPackage\Content\Strips\Fields\File;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\Fields\Image;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\Money;
use Made\CmsPackage\Content\Strips\Fields\Number;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripType;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Tests\Fixtures\Strips\ButtonStyle;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Hero;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Nested\Cards;

const STRIP_FIXTURES = __DIR__.'/../../../Fixtures/Strips';

it('finds the strip types in the folder and its sub-folders', function (): void {
    $catalogue = StripTypes::discover(STRIP_FIXTURES.'/Valid', 'Made\CmsPackage\Tests\Fixtures\Strips\Valid');

    expect(array_map(static fn (StripType $type): string => $type::class, $catalogue->all()))
        ->toBe([Hero::class, Cards::class]);
});

it('accepts a namespace with surrounding backslashes and a path with a trailing slash', function (): void {
    $catalogue = StripTypes::discover(STRIP_FIXTURES.'/Valid/', '\Made\CmsPackage\Tests\Fixtures\Strips\Valid\\');

    expect($catalogue->has('hero'))->toBeTrue()
        ->and($catalogue->has('cards'))->toBeTrue();
});

it('is empty when the folder does not exist', function (): void {
    expect(StripTypes::discover(STRIP_FIXTURES.'/Missing', 'App\Cms\Strips')->all())->toBe([]);
});

it('skips files whose class does not match the namespace', function (): void {
    expect(StripTypes::discover(STRIP_FIXTURES.'/Valid', 'App\Cms\Strips')->all())->toBe([]);
});

it('finds a strip type by its key', function (): void {
    $hero = new Hero;
    $catalogue = new StripTypes([$hero, new Cards]);

    expect($catalogue->find('hero'))->toBe($hero)
        ->and($catalogue->has('hero'))->toBeTrue()
        ->and($catalogue->has('quote'))->toBeFalse();
});

it('lists the strip types by label', function (): void {
    $catalogue = new StripTypes([new InlineStripType('quote', [Text::make('quote')]), new Hero, new Cards]);

    expect(array_map(static fn (StripType $type): string => $type->label(), $catalogue->all()))
        ->toBe(['Hero', 'Inline Strip Type', 'Kaarten']);
});

it('lists the strip types by category in the order of the site, the others by name, those without one last', function (): void {
    $type = static fn (string $key, string $label, ?string $category = null): StripType => new InlineStripType($key, [Text::make('kop')], $label, $category);

    $catalogue = new StripTypes([
        $type('faq', 'Veelgestelde vragen', 'Tekst en beeld'),
        $type('icons', 'Icons'),
        $type('contact', 'Contact', 'Contact'),
        $type('hero', 'Hero', 'Kop van de pagina'),
        $type('cijfers', 'Cijfers', 'Tekst en beeld'),
        $type('sponsors', 'Sponsors'),
        $type('lid', 'Lid worden', 'Oproep'),
        $type('agenda', 'Agenda', 'Actueel'),
    ], categories: ['Kop van de pagina', 'Tekst en beeld', 'Oproep']);

    expect(array_map(static fn (StripType $type): string => $type->key(), $catalogue->all()))
        ->toBe(['hero', 'cijfers', 'faq', 'lid', 'agenda', 'contact', 'icons', 'sponsors']);
});

it('keeps the order of the site for the categories it lists and leaves out the ones no type has', function (): void {
    $catalogue = StripTypes::discover(STRIP_FIXTURES.'/Valid', 'Made\CmsPackage\Tests\Fixtures\Strips\Valid', ['Kop van de pagina']);

    expect(array_map(static fn (StripType $type): string => $type::class, $catalogue->all()))
        ->toBe([Hero::class, Cards::class]);
});

it('refuses a category or a picture that breaks the rules', function (?string $category, ?string $preview, string $message): void {
    expect(fn () => new StripTypes([new InlineStripType('hero', [Text::make('kop')], stripCategory: $category, stripPreview: $preview)]))
        ->toThrow(InvalidStripType::class, $message);
})->with([
    'an empty category' => ['', null, 'has an empty category'],
    'a category of spaces' => ['   ', null, 'has an empty category'],
    'a category with a space at its end' => ['Oproep ', null, 'has the category [Oproep ] with spaces at its edges'],
    'a category with a space at its start' => [' Oproep', null, 'has the category [ Oproep] with spaces at its edges'],
    'a category on two lines' => ["Kop\nvan de pagina", null, 'has a category on more than one line'],
    'a picture from the root' => [null, '/cms/strips/hero.webp', 'has the picture [/cms/strips/hero.webp]'],
    'a picture above the public folder' => [null, '../hero.webp', 'has the picture [../hero.webp]'],
    'a picture above the public folder further on' => [null, 'cms/../../hero.webp', 'has the picture [cms/../../hero.webp]'],
    'a picture at an address' => [null, 'https://example.com/hero.webp', 'has the picture [https://example.com/hero.webp]'],
    'a picture at another host' => [null, '//example.com/hero.webp', 'has the picture [//example.com/hero.webp]'],
    'a picture with a backslash' => [null, 'cms\\strips\\hero.webp', 'has the picture [cms\\strips\\hero.webp]'],
    'an svg' => [null, 'cms/strips/hero.svg', 'has the picture [cms/strips/hero.svg]'],
    'a document' => [null, 'cms/strips/hero.pdf', 'has the picture [cms/strips/hero.pdf]'],
    'a picture without an extension' => [null, 'cms/strips/hero', 'has the picture [cms/strips/hero]'],
    'an empty picture' => [null, '', 'has the picture []'],
]);

it('accepts a picture in the public folder of the site', function (string $preview): void {
    $catalogue = new StripTypes([new InlineStripType('hero', [Text::make('kop')], stripCategory: 'Kop van de pagina', stripPreview: $preview)]);

    expect($catalogue->find('hero')->preview())->toBe($preview);
})->with([
    'webp' => 'cms/strips/hero.webp',
    'png' => 'hero.png',
    'jpg' => 'cms/strips/hero.jpg',
    'jpeg' => 'cms/strips/hero.jpeg',
    'gif' => 'cms/strips/hero.gif',
    'avif' => 'cms/strips/hero.avif',
    'capitals' => 'cms/strips/Hero.WEBP',
    'dots in its name' => 'cms/strips/hero.v2.webp',
]);

it('refuses an unknown key', function (): void {
    expect(fn () => (new StripTypes([new Hero]))->find('quote'))
        ->toThrow(UnknownStripType::class, 'Strip type [quote] is not in the catalogue.');
});

it('refuses two strip types with the same key', function (): void {
    expect(fn () => StripTypes::discover(STRIP_FIXTURES.'/Duplicate', 'Made\CmsPackage\Tests\Fixtures\Strips\Duplicate'))
        ->toThrow(DuplicateStripType::class, 'Strip types [Made\CmsPackage\Tests\Fixtures\Strips\Duplicate\First] and [Made\CmsPackage\Tests\Fixtures\Strips\Duplicate\Second] share the key [hero].');
});

it('refuses a definition that breaks the rules', function (string $key, Closure $fields, string $message): void {
    /** @var list<Field> $list */
    $list = $fields();

    expect(fn () => new StripTypes([new InlineStripType($key, $list)]))
        ->toThrow(InvalidStripType::class, $message);
})->with([
    'a key with capitals' => ['Hero', fn (): array => [Text::make('kop')], 'has an invalid key [Hero]'],
    'a key with a dot' => ['site.hero', fn (): array => [Text::make('kop')], 'has an invalid key [site.hero]'],
    'a field key with a dash' => ['hero', fn (): array => [Text::make('gaat-naar')], 'has an invalid field key [gaat-naar]'],
    'a reserved field' => ['hero', fn (): array => [Text::make('type')], 'may not use the reserved field [type]'],
    'a reserved field in an item' => ['hero', fn (): array => [Items::make('kaarten', [Text::make('id')])], 'may not use the reserved field [id]'],
    'a field twice' => ['hero', fn (): array => [Text::make('kop'), Text::make('kop')], 'has the field [kop] twice'],
    'a field twice in an item' => ['hero', fn (): array => [Items::make('kaarten', [Text::make('titel'), Text::make('titel')])], 'has the field [titel] twice'],
    'a negative minimum' => ['hero', fn (): array => [Items::make('kaarten', [Text::make('titel')])->min(-1)], 'field [kaarten] has an invalid min or max'],
    'a maximum of zero' => ['hero', fn (): array => [Items::make('kaarten', [Text::make('titel')])->max(0)], 'field [kaarten] has an invalid min or max'],
    'a minimum above the maximum' => ['hero', fn (): array => [Items::make('kaarten', [Text::make('titel')])->min(3)->max(2)], 'field [kaarten] has an invalid min or max'],
    'a choice without options' => ['hero', fn (): array => [Choice::make('stijl', [])], 'field [stijl] has no options'],
    'items without fields' => ['hero', fn (): array => [Items::make('kaarten', [])], 'field [kaarten] has no fields'],
    'items inside items' => ['hero', fn (): array => [Items::make('rijen', [Items::make('kaarten', [Text::make('titel')])])], 'field [kaarten] is a list inside a list'],
    'an unknown heading level' => ['hero', fn (): array => [Heading::make('kop')->tags(['h2', 'p'])], 'field [kop] has an unknown heading level [p]'],
    'an unknown default level' => ['hero', fn (): array => [Heading::make('kop')->tag('h7')], 'field [kop] has an unknown heading level [h7]'],
    'a default level outside its levels' => ['hero', fn (): array => [Heading::make('kop')->tag('h1')->tags(['h2', 'h3'])], 'field [kop] has the default level [h1] outside its levels'],
    'a heading without levels' => ['hero', fn (): array => [Heading::make('kop')->tags([])], 'field [kop] has the default level [h2] outside its levels'],
    'a default level outside its levels in an item' => ['hero', fn (): array => [Items::make('kaarten', [Heading::make('titel')->tag('h3')->tags(['h2'])])], 'field [titel] has the default level [h3] outside its levels'],
    'a heading style that is no heading' => ['hero', fn (): array => [Heading::make('kop')->styles(['h1', 'span'])], 'field [kop] has the heading style [span]; use h1 to h6'],
    'an unknown heading style' => ['hero', fn (): array => [Heading::make('kop')->styles(['h2', 'groot'])], 'field [kop] has the heading style [groot]; use h1 to h6'],
    'a heading with no styles' => ['hero', fn (): array => [Heading::make('kop')->styles([])], 'field [kop] has no heading styles; give one or more of h1 to h6, or leave styles() out'],
    'a default style without styles' => ['hero', fn (): array => [Heading::make('kop')->style('h1')], 'field [kop] has a default style without styles; give its styles with styles()'],
    'a default style outside its styles' => ['hero', fn (): array => [Heading::make('kop')->styles(['h2', 'h3'])->style('h1')], 'field [kop] has the default style [h1] outside its styles'],
    'the default level of no heading as the default style' => ['hero', fn (): array => [Heading::make('kop')->tag('span')->styles(['h1', 'h2'])], 'field [kop] has the default style [span] outside its styles'],
    'a default style outside its styles in an item' => ['hero', fn (): array => [Items::make('kaarten', [Heading::make('titel')->tag('h3')->styles(['h2'])])], 'field [titel] has the default style [h3] outside its styles'],
    'rich text with h1 as a sub-heading' => ['tekst', fn (): array => [RichText::make('tekst')->headings(['h1', 'h2'])], 'field [tekst] takes the heading level [h1] in its text; use h2 to h6, the page has its own h1'],
    'rich text with an unknown sub-heading' => ['tekst', fn (): array => [RichText::make('tekst')->headings(['h2', 'h7'])], 'field [tekst] takes the heading level [h7] in its text; use h2 to h6'],
    'rich text with no heading as a sub-heading' => ['tekst', fn (): array => [RichText::make('tekst')->headings(['span'])], 'field [tekst] takes the heading level [span] in its text; use h2 to h6'],
    'rich text with sub-headings at no level' => ['tekst', fn (): array => [RichText::make('tekst')->headings([])], 'field [tekst] takes sub-headings at no level; give one or more of h2 to h6, or leave headings() out'],
    'rich text in an item with h1 as a sub-heading' => ['tekst', fn (): array => [Items::make('groepen', [RichText::make('uitleg')->headings(['h1'])])], 'field [uitleg] takes the heading level [h1] in its text'],
    'an image with a default' => ['hero', fn (): array => [Image::make('foto')->default(12)], 'field [foto] is an image and cannot have a default'],
    'an image with a default in an item' => ['hero', fn (): array => [Items::make('kaarten', [Image::make('icoon')->default(12)])], 'field [icoon] is an image and cannot have a default'],
    'a file with a default' => ['downloads', fn (): array => [File::make('bestand')->default(12)], 'field [bestand] is a file and cannot have a default'],
    'a file with a default in an item' => ['downloads', fn (): array => [Items::make('bestanden', [File::make('bestand')->default(12)])], 'field [bestand] is a file and cannot have a default'],
    'a file without kinds' => ['downloads', fn (): array => [File::make('bestand')->kinds()], 'field [bestand] is a file that takes no kind or an image'],
    'a file that takes images' => ['downloads', fn (): array => [File::make('bestand')->kinds(MediaKind::Document, MediaKind::Image)], 'field [bestand] is a file that takes no kind or an image'],
    'a list with a default that holds a file' => ['hero', fn (): array => [Items::make('fotos', [Image::make('foto')])->default([['foto' => 7]])], 'field [fotos] has a default that holds a file of the media library'],
    'a number with a minimum above its maximum' => ['hero', fn (): array => [Number::make('leden')->min(5)->max(4)], 'field [leden] has an invalid min or max'],
    'a number with a default that is no number' => ['hero', fn (): array => [Number::make('leden')->default('veel')], 'field [leden] has a default it would refuse from an editor'],
    'a number with a default below its minimum' => ['hero', fn (): array => [Number::make('leden')->min(1)->default(0)], 'field [leden] has a default it would refuse from an editor'],
    'a number with a default in an item above its maximum' => ['hero', fn (): array => [Items::make('teams', [Number::make('spelers')->max(6)->default(7)])], 'field [spelers] has a default it would refuse from an editor'],
    'an amount with a minimum above its maximum' => ['hero', fn (): array => [Money::make('prijs')->min(10)->max(9.99)], 'field [prijs] has an invalid min or max'],
    'an amount with a default that is no amount' => ['hero', fn (): array => [Money::make('prijs')->default('gratis')], 'field [prijs] has a default it would refuse from an editor'],
    'an amount with a default with cents it does not take' => ['hero', fn (): array => [Money::make('prijs')->withoutCents()->default('27,50')], 'field [prijs] has a default it would refuse from an editor'],
    'an amount with a default above its maximum' => ['hero', fn (): array => [Money::make('prijs')->max(25)->default(30)], 'field [prijs] has a default it would refuse from an editor'],
    'an amount in a currency without its code' => ['hero', fn (): array => [Money::make('prijs')->currency('euro')], 'field [prijs] has the currency [euro]; use its code of three capitals, such as EUR'],
    'a field shown by an unknown field' => ['kolommen', fn (): array => [Text::make('kolom_3')->showWhen('aantal', '3')], 'field [kolom_3] shows for the field [aantal], which is no choice above it'],
    'a field shown by a field that is no choice' => ['kolommen', fn (): array => [Text::make('aantal'), Text::make('kolom_3')->showWhen('aantal', '3')], 'field [kolom_3] shows for the field [aantal], which is no choice above it'],
    'a field shown by a choice below it' => ['kolommen', fn (): array => [Text::make('kolom_3')->showWhen('aantal', '3'), Choice::make('aantal', ['1', '2', '3'])], 'field [kolom_3] shows for the field [aantal], which is no choice above it'],
    'a choice shown by itself' => ['kolommen', fn (): array => [Choice::make('aantal', ['1', '2', '3'])->showWhen('aantal', '3')], 'field [aantal] shows for the field [aantal], which is no choice above it'],
    'a field in an item shown by a choice outside it' => ['kolommen', fn (): array => [
        Choice::make('soort', ['pagina', 'bestand']),
        Items::make('knoppen', [Text::make('tekst')->showWhen('soort', 'pagina')]),
    ], 'field [tekst] shows for the field [soort], which is no choice above it'],
    'a field shown by a value that is no option' => ['kolommen', fn (): array => [Choice::make('aantal', ['1', '2', '3']), Text::make('kolom_4')->showWhen('aantal', ['3', '4'])], 'field [kolom_4] shows for the value [4], which is no option of [aantal]'],
    'a field shown by no value' => ['kolommen', fn (): array => [Choice::make('aantal', ['1', '2', '3']), Text::make('kolom_3')->showWhen('aantal', [])], 'field [kolom_3] shows for no value of [aantal]'],
    'a field in an item shown by a value that is no option' => ['kolommen', fn (): array => [
        Items::make('knoppen', [Choice::make('soort', ['pagina' => 'Naar een pagina']), Text::make('bestand')->showWhen('soort', 'bestand')]),
    ], 'field [bestand] shows for the value [bestand], which is no option of [soort]'],
]);

it('takes rich text with sub-headings below h1, also in an item', function (): void {
    $catalogue = new StripTypes([new InlineStripType('tekst', [
        RichText::make('tekst')->headings(['h2', 'h3']),
        Items::make('groepen', [RichText::make('uitleg')->headings(['h6', 'h4'])]),
    ])]);

    expect($catalogue->has('tekst'))->toBeTrue();
});

it('takes a field shown by a choice above it, also in an item and for a list', function (): void {
    $catalogue = new StripTypes([new InlineStripType('kolommen', [
        Choice::make('aantal', ['1', '2', '3']),
        Choice::make('soort', ButtonStyle::class)->showWhen('aantal', [2, 3]),
        Text::make('kolom_3')->showWhen('soort', ButtonStyle::Secondary),
        Items::make('knoppen', [
            Choice::make('soort', ['pagina' => 'Naar een pagina', 'bestand' => 'Een bestand']),
            Text::make('adres')->showWhen('soort', 'pagina'),
        ])->showWhen('aantal', '3'),
    ])]);

    expect($catalogue->has('kolommen'))->toBeTrue();
});

it('takes a number and an amount with a default within their limits', function (): void {
    $catalogue = new StripTypes([new InlineStripType('contributie', [
        Number::make('leden')->min(0)->max(500)->default(120),
        Money::make('prijs')->withoutCents()->min(0)->max(100)->default(25),
        Money::make('korting')->currency('USD')->min(-10)->default('-2,50'),
    ])]);

    expect($catalogue->find('contributie')->defaults())->toBe([
        'leden' => 120,
        'prijs' => ['cents' => 2500, 'currency' => 'EUR'],
        'korting' => ['cents' => -250, 'currency' => 'USD'],
    ]);
});

it('allows the names type and visible inside an item', function (): void {
    $catalogue = new StripTypes([new InlineStripType('hero', [Items::make('kaarten', [Text::make('type'), Text::make('visible')])])]);

    expect($catalogue->has('hero'))->toBeTrue();
});

it('names the strip type class in a definition error', function (): void {
    expect(fn () => new StripTypes([new InlineStripType('hero', [Text::make('id')])]))
        ->toThrow(InvalidStripType::class, 'Strip type [Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType] may not use the reserved field [id].');
});
