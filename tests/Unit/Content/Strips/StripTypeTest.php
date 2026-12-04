<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Made\CmsPackage\Content\Data\LinkPlace;
use Made\CmsPackage\Content\Enums\LinkTextSource;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Route;
use Made\CmsPackage\Content\Strips\Fields\Choice;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\Fields\Image;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\LongText;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripType;
use Made\CmsPackage\Tests\Fixtures\Strips\Banner;
use Made\CmsPackage\Tests\Fixtures\Strips\Columns;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;
use Made\CmsPackage\Tests\Fixtures\Strips\Teaser;
use Made\CmsPackage\Tests\Fixtures\Strips\Trail;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Hero;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Nested\Cards;

/**
 * @param  array<string, mixed>  $values
 * @return array<string, list<string>>
 */
function stripErrors(StripType $type, array $values): array
{
    return Validator::make($values, $type->rules(), [], $type->attributes())->errors()->toArray();
}

/**
 * @return array<string, mixed>
 */
function validHero(): array
{
    return [
        'kop' => 'TTV Merwestad',
        'knoppen' => [['tekst' => 'Lid worden', 'gaat_naar' => ['url' => '/lid-worden'], 'stijl' => 'primary']],
    ];
}

it('falls back to a label from the class name and no description, category, preview, view or extra data', function (): void {
    $hero = new Hero;

    expect($hero->label())->toBe('Hero')
        ->and($hero->description())->toBeNull()
        ->and($hero->category())->toBeNull()
        ->and($hero->preview())->toBeNull()
        ->and($hero->view())->toBeNull()
        ->and($hero->with(['kop' => 'Welkom']))->toBe([])
        ->and($hero->withPage(['kop' => 'Welkom'], new Page))->toBe([]);
});

it('lets the site override its label, description, view and extra data', function (): void {
    $cards = new Cards;

    expect($cards->label())->toBe('Kaarten')
        ->and($cards->description())->toBe('Een rij kaarten met een titel.')
        ->and($cards->view())->toBe('site.cards')
        ->and($cards->with(['kaarten' => [['titel' => 'Een'], ['titel' => 'Twee']]]))->toBe(['aantal' => 2]);
});

it('lets the site put it in a category of the catalogue and show a picture of it there', function (): void {
    $type = new InlineStripType('hero', [Text::make('kop')], stripCategory: 'Kop van de pagina', stripPreview: 'cms/strips/hero.webp');

    expect($type->category())->toBe('Kop van de pagina')
        ->and($type->preview())->toBe('cms/strips/hero.webp');
});

it('collects the rules of all its fields by path', function (): void {
    expect(array_keys((new Hero)->rules()))->toBe([
        'label', 'kop', 'intro', 'tekst',
        'actie', 'actie.text', 'actie.link',
        'knoppen', 'knoppen.*', 'knoppen.*.id', 'knoppen.*.tekst', 'knoppen.*.gaat_naar', 'knoppen.*.stijl',
        'foto',
    ]);
});

it('collects with its values only the rules of the fields they show, in a list per item', function (): void {
    $rules = (new Columns)->rules([
        'aantal' => '2',
        'knoppen' => [['soort' => 'pagina'], ['soort' => 'bestand'], 'geen item'],
    ]);

    expect(array_keys($rules))->toBe([
        'aantal', 'kolom_1', 'kolom_2',
        'knoppen', 'knoppen.*', 'knoppen.*.id',
        'knoppen.0.tekst', 'knoppen.0.soort', 'knoppen.0.link',
        'knoppen.1.tekst', 'knoppen.1.soort', 'knoppen.1.bestand',
        'knoppen.2.tekst', 'knoppen.2.soort', 'knoppen.2.link',
    ]);
});

it('collects the rules of every field without values, and of every item field for a list that is no list', function (): void {
    expect(array_keys((new Columns)->rules()))->toContain('kolom_3', 'knoppen.*.link', 'knoppen.*.bestand')
        ->and(array_keys((new Columns)->rules(['aantal' => '1', 'knoppen' => ['a' => []]])))->toBe([
            'aantal', 'kolom_1', 'knoppen', 'knoppen.*', 'knoppen.*.id', 'knoppen.*.tekst', 'knoppen.*.soort', 'knoppen.*.link', 'knoppen.*.bestand',
        ]);
});

it('wipes the fields the values hide to their default when it cleans them, also inside items', function (): void {
    $values = (new Columns)->normalize([
        'aantal' => '1',
        'kolom_1' => '<p>Eén</p>',
        'kolom_2' => '<p>Twee</p>',
        'knoppen' => [['id' => '9b3e1a52-7c0d-4f8e-9a61-2d5c8e7f4b10', 'tekst' => 'Schema', 'soort' => 'bestand', 'link' => ['url' => '/schema'], 'bestand' => 12]],
    ]);

    expect($values)->toBe([
        'aantal' => '1',
        'kolom_1' => '<p>Eén</p>',
        'kolom_2' => null,
        'knoppen' => [['id' => '9b3e1a52-7c0d-4f8e-9a61-2d5c8e7f4b10', 'tekst' => 'Schema', 'soort' => 'bestand', 'link' => null, 'bestand' => 12]],
    ]);
});

it('labels every path for the validation messages', function (): void {
    expect((new Hero)->attributes())->toBe([
        'label' => 'Label',
        'kop' => 'Kop',
        'intro' => 'Intro',
        'tekst' => 'Tekst',
        'actie' => 'Actie',
        'actie.text' => 'Tekst',
        'actie.link' => 'Gaat naar',
        'knoppen' => 'Knoppen',
        'knoppen.*' => 'Item',
        'knoppen.*.tekst' => 'Tekst',
        'knoppen.*.gaat_naar' => 'Gaat naar',
        'knoppen.*.stijl' => 'Stijl',
        'foto' => 'Foto',
    ]);
});

it('starts a new strip with the defaults of its fields', function (): void {
    expect((new Hero)->defaults())->toBe([
        'label' => null,
        'kop' => 'Welkom',
        'intro' => null,
        'tekst' => null,
        'actie' => null,
        'knoppen' => [],
        'foto' => null,
    ]);
});

it('accepts valid content', function (): void {
    expect(stripErrors(new Hero, validHero()))->toBe([]);
});

it('refuses content that breaks the definition', function (array $change, string $path): void {
    expect(stripErrors(new Hero, [...validHero(), ...$change]))->toHaveKey($path);
})->with([
    'a required field is missing' => [['kop' => null], 'kop'],
    'a text is too long' => [['kop' => str_repeat('a', 256)], 'kop'],
    'too few items' => [['knoppen' => []], 'knoppen'],
    'too many items' => [['knoppen' => array_fill(0, 3, ['tekst' => 'Ga', 'gaat_naar' => ['url' => '/']])], 'knoppen'],
    'items are no list' => [['knoppen' => ['a' => ['tekst' => 'Ga', 'gaat_naar' => ['url' => '/']]]], 'knoppen'],
    'an item has an unknown field' => [['knoppen' => [['tekst' => 'Ga', 'gaat_naar' => ['url' => '/'], 'kleur' => 'rood']]], 'knoppen.0'],
    'a required field in an item is missing' => [['knoppen' => [['gaat_naar' => ['url' => '/']]]], 'knoppen.0.tekst'],
    'a choice outside the options' => [['knoppen' => [['tekst' => 'Ga', 'gaat_naar' => ['url' => '/'], 'stijl' => 'groot']]], 'knoppen.0.stijl'],
    'an invalid address' => [['knoppen' => [['tekst' => 'Ga', 'gaat_naar' => ['url' => 'javascript:alert(1)']]]], 'knoppen.0.gaat_naar'],
    'a link with a page and an address' => [['knoppen' => [['tekst' => 'Ga', 'gaat_naar' => ['page' => 1, 'url' => '/']]]], 'knoppen.0.gaat_naar'],
]);

it('cleans the values after validation, also inside items', function (): void {
    $normalized = (new Hero)->normalize([
        'kop' => '<b>Welkom</b>',
        'tekst' => '<h2>Over</h2><p>Wij <strong>spelen</strong>.</p><script>x</script>',
        'actie' => ['text' => 'Ga', 'link' => ['page' => '4']],
        'knoppen' => [['id' => '6f1d2c3b-4a5e-4f60-8b7c-1d2e3f4a5b6c', 'tekst' => 'Ga', 'gaat_naar' => ['url' => ' /lid-worden ']]],
    ]);

    expect($normalized)->toBe([
        'kop' => '<b>Welkom</b>',
        'tekst' => '<p>Over</p><p>Wij <strong>spelen</strong>.</p>',
        'actie' => ['text' => 'Ga', 'link' => ['page' => 4]],
        'knoppen' => [['id' => '6f1d2c3b-4a5e-4f60-8b7c-1d2e3f4a5b6c', 'tekst' => 'Ga', 'gaat_naar' => ['url' => '/lid-worden']]],
    ]);
});

it('merges new values into the stored ones: a field it gets replaces, a field it does not get stays', function (): void {
    $stored = [
        'kop' => 'Oud',
        'intro' => 'Blijft',
        'knoppen' => [['id' => '6f1d2c3b-4a5e-4f60-8b7c-1d2e3f4a5b6c', 'tekst' => 'Lid worden', 'gaat_naar' => ['url' => '/lid-worden'], 'stijl' => 'primary']],
        'oud' => 'x',
    ];

    expect((new Hero)->merge($stored, [
        'kop' => 'Nieuw',
        'tekst' => null,
        'knoppen' => [['id' => '6f1d2c3b-4a5e-4f60-8b7c-1d2e3f4a5b6c', 'tekst' => 'Word lid'], ['tekst' => 'Contact']],
        'onbekend' => 'y',
    ]))->toBe([
        'kop' => 'Nieuw',
        'intro' => 'Blijft',
        'knoppen' => [
            ['id' => '6f1d2c3b-4a5e-4f60-8b7c-1d2e3f4a5b6c', 'tekst' => 'Word lid', 'gaat_naar' => ['url' => '/lid-worden'], 'stijl' => 'primary'],
            ['tekst' => 'Contact'],
        ],
        'oud' => 'x',
        'tekst' => null,
        'onbekend' => 'y',
    ]);
});

it('keeps the stored levels of its headings, also in a list, and leaves the other fields alone', function (): void {
    $card = '6f1d2c3b-4a5e-4f60-8b7c-1d2e3f4a5b6c';
    $stored = ['kop' => ['text' => 'Welkom', 'tag' => 'h3'], 'label' => 'Oud', 'kaarten' => [['id' => $card, 'titel' => ['text' => 'Een', 'tag' => 'h2']]]];

    expect((new Banner)->keepLevels($stored, [
        'kop' => ['text' => 'Hallo', 'tag' => 'h1'],
        'label' => 'Nieuw',
        'kaarten' => [['id' => $card, 'titel' => ['text' => 'Een', 'tag' => 'h3']], ['titel' => ['text' => 'Twee', 'tag' => 'h2']]],
        'onbekend' => 'y',
    ]))->toBe([
        'kop' => ['text' => 'Hallo', 'tag' => 'h3'],
        'label' => 'Nieuw',
        'kaarten' => [['id' => $card, 'titel' => ['text' => 'Een', 'tag' => 'h2']], ['titel' => ['text' => 'Twee', 'tag' => 'h3']]],
        'onbekend' => 'y',
    ]);
});

it('keeps the levels of the fields it gets only', function (): void {
    expect((new Banner)->keepLevels(['kop' => ['text' => 'Welkom', 'tag' => 'h3']], ['label' => 'Nieuw']))->toBe(['label' => 'Nieuw']);
});

it('renders every field in the order of its definition, a missing one from its default', function (): void {
    expect((new Hero)->render(['tekst' => '<p>Hoi</p>', 'kop' => 'TTV Merwestad', 'oud' => 'x']))->toBe([
        'label' => null,
        'kop' => 'TTV Merwestad',
        'intro' => null,
        'tekst' => '<p>Hoi</p>',
        'actie' => null,
        'knoppen' => [],
        'foto' => null,
    ]);

    expect((new Hero)->render([])['kop'])->toBe('Welkom');
});

it('renders the links and buttons inside its fields', function (): void {
    $rendered = (new Hero)->render([
        'actie' => ['text' => 'Ga', 'link' => ['url' => '/ga']],
        'knoppen' => [['tekst' => 'Lid worden', 'gaat_naar' => ['url' => '/lid-worden']]],
    ]);

    expect($rendered['actie'])->toBe(['text' => 'Ga', 'link' => ['href' => '/ga', 'target' => null, 'rel' => null]])
        ->and($rendered['knoppen'])->toBe([['id' => null, 'tekst' => 'Lid worden', 'gaat_naar' => ['href' => '/lid-worden', 'target' => null, 'rel' => null], 'stijl' => null]]);
});

it('gives the places of its links, each with the text it has there', function (): void {
    $places = (new Hero)->linkPlaces([
        'kop' => 'Speel mee',
        'actie' => ['text' => 'Lid worden', 'link' => ['page' => 3]],
        'knoppen' => [
            ['id' => 'k1', 'tekst' => 'Trainingen', 'gaat_naar' => ['url' => '/trainingen']],
            ['id' => 'k2', 'gaat_naar' => ['link' => 7]],
            ['id' => 'k3', 'tekst' => 'Leeg'],
        ],
    ]);

    expect(array_map(static fn (LinkPlace $place): array => [$place->path, $place->value, $place->text, $place->source], $places))->toBe([
        ['actie.link', ['page' => 3], 'Lid worden', LinkTextSource::Button],
        ['knoppen.k1.gaat_naar', ['url' => '/trainingen'], 'Trainingen', LinkTextSource::Summary],
        ['knoppen.k2.gaat_naar', ['link' => 7], 'Speel mee', LinkTextSource::Summary],
    ]);
});

it('hands every link to a map and keeps the rest of its values', function (): void {
    $values = (new Hero)->mapLinks([
        'kop' => 'Speel mee',
        'actie' => ['text' => 'Lid worden', 'link' => ['page' => 3]],
        'knoppen' => [['id' => 'k1', 'tekst' => 'Trainingen', 'gaat_naar' => ['url' => '/trainingen']], ['id' => 'k2', 'tekst' => 'Leeg']],
    ], static fn (array $link): array => ['link' => 9]);

    expect($values)->toBe([
        'kop' => 'Speel mee',
        'actie' => ['text' => 'Lid worden', 'link' => ['link' => 9]],
        'knoppen' => [['id' => 'k1', 'tekst' => 'Trainingen', 'gaat_naar' => ['link' => 9]], ['id' => 'k2', 'tekst' => 'Leeg']],
    ]);
});

it('adds the extra data of the site to the rendered values', function (): void {
    expect((new Cards)->render(['kaarten' => [['titel' => 'Een'], ['titel' => 'Twee']]]))->toBe([
        'kaarten' => [['id' => null, 'titel' => 'Een', 'icoon' => null], ['id' => null, 'titel' => 'Twee', 'icoon' => null]],
        'aantal' => 2,
    ]);
});

it('hands the extra data the rendered values and lets it override a field', function (): void {
    expect((new Teaser)->render(['kop' => 'Van de redacteur', 'lees_meer' => ['url' => '/nieuws']]))->toBe([
        'kop' => 'Uit with',
        'lees_meer' => ['href' => '/nieuws', 'target' => null, 'rel' => null],
        'doel' => ['href' => '/nieuws', 'target' => null, 'rel' => null],
        'type' => 'overschreven',
    ]);
});

it('hands the extra data of a site that only overrides with() the same values on a page', function (): void {
    $values = ['kop' => 'Van de redacteur', 'lees_meer' => ['url' => '/nieuws']];

    expect((new Teaser)->render($values, page: new Page))->toBe((new Teaser)->render($values))
        ->and((new Teaser)->withPage(['lees_meer' => '/nieuws'], new Page))->toBe(['kop' => 'Uit with', 'doel' => '/nieuws', 'type' => 'overschreven']);
});

it('hands the extra data the page the strip is on, and renders without it when there is no page', function (): void {
    $services = (new Page(['title' => 'Diensten']))->setRelation('parent', null)->setRelation('route', new Route(['path' => '/diensten']));
    $services->status = PageStatus::Published;
    $page = (new Page(['title' => 'Webapplicatie']))->setRelation('parent', $services);

    expect((new Trail)->render(['kop' => ['text' => 'Webapplicatie', 'tag' => 'h1']], page: $page))->toBe([
        'kop' => ['text' => 'Webapplicatie', 'tag' => 'h1'],
        'kruimelpad' => [['titel' => 'Diensten', 'href' => '/diensten']],
        'pagina' => 'Webapplicatie',
    ])->and((new Trail)->render(['kop' => ['text' => 'Webapplicatie', 'tag' => 'h1']]))->toBe([
        'kop' => ['text' => 'Webapplicatie', 'tag' => 'h1'],
    ]);
});

it('describes itself for the side panel: its key, name, explanation and fields in order', function (): void {
    $description = (new Cards)->describe();

    expect($description['key'])->toBe('cards')
        ->and($description['label'])->toBe('Kaarten')
        ->and($description['description'])->toBe('Een rij kaarten met een titel.')
        ->and(array_column($description['fields'], 'key'))->toBe(['kaarten'])
        ->and(array_column((new Hero)->describe()['fields'], 'type'))
        ->toBe(['text', 'text', 'long_text', 'rich_text', 'button', 'items', 'image']);
});

it('names the fields that are headings for the overview of the headings, a heading in a list with its list', function (): void {
    expect((new Banner)->headings())->toBe([
        ['path' => 'kop', 'list' => null],
        ['path' => 'kaarten.*.titel', 'list' => 'Kaarten'],
    ])->and((new Hero)->headings())->toBe([]);
});

it('names the rich text that takes sub-headings for the overview of the headings, one in a list with its list', function (): void {
    $type = new InlineStripType('tekst', [
        RichText::make('tekst')->headings(['h2', 'h3']),
        RichText::make('noot'),
        Items::make('groepen', [RichText::make('uitleg')->headings(['h4'])])->label('Groepen'),
    ]);

    expect($type->headingTexts())->toBe([
        ['path' => 'tekst', 'list' => null],
        ['path' => 'groepen.*.uitleg', 'list' => 'Groepen'],
    ])->and($type->headings())->toBe([])
        ->and((new Banner)->headingTexts())->toBe([]);
});

it('validates with messages of its own, in the language of the CMS', function (array $values, string $path, string $message): void {
    app()->setLocale('nl');
    $hero = new Hero;

    $errors = Validator::make([...validHero(), ...$values], $hero->rules(), $hero->messages(), $hero->attributes())
        ->errors()
        ->toArray();

    expect($errors[$path][0] ?? null)->toBe($message);
})->with([
    'required' => [['kop' => null], 'kop', 'Vul Kop in.'],
    'string' => [['label' => ['a']], 'label', 'Label moet tekst zijn.'],
    'too long' => [['label' => str_repeat('a', 256)], 'label', 'Label mag niet langer zijn dan 255 tekens.'],
    'not a list' => [['knoppen' => 'nee'], 'knoppen', 'Knoppen heeft niet de juiste vorm.'],
    'too few' => [['knoppen' => []], 'knoppen', 'Knoppen heeft er minstens 1 nodig.'],
    'too many' => [['knoppen' => array_fill(0, 3, validHero()['knoppen'][0])], 'knoppen', 'Knoppen mag er niet meer dan 2 hebben.'],
    'not one of the options' => [['knoppen' => [[...validHero()['knoppen'][0], 'stijl' => 'groot']]], 'knoppen.0.stijl', 'Kies bij Stijl een van de mogelijkheden.'],
    'part of a button' => [['actie' => ['link' => ['url' => '/']]], 'actie.text', 'Vul Tekst in.'],
]);

it('validates with English messages too', function (): void {
    app()->setLocale('en');
    $hero = new Hero;

    $errors = Validator::make(['kop' => null], $hero->rules(), $hero->messages(), $hero->attributes())->errors();

    expect($errors->first('kop'))->toBe('Fill in Kop.');
});

it('sums up a strip by its first text, then by the items of a list', function (array $values, ?string $summary): void {
    expect((new Hero)->summary($values))->toBe($summary);
})->with([
    'the first text in the order of the fields' => [['label' => '', 'kop' => 'TTV Merwestad', 'intro' => 'Sinds 1962'], 'TTV Merwestad'],
    'a missing field from its default' => [['label' => null], 'Welkom'],
    'a list only without any text' => [['kop' => '', 'knoppen' => [['tekst' => 'Lid worden'], ['tekst' => 'Contact']]], 'Lid worden, Contact'],
    'nothing to show' => [['kop' => '', 'knoppen' => []], null],
]);

it('keeps a summary short', function (): void {
    expect(mb_strlen((string) (new Hero)->summary(['kop' => str_repeat('a', 200)])))->toBeLessThanOrEqual(123);
});

it('gives the levels of the headings a visitor gets, in the order of its fields and items, a missing one from its default', function (): void {
    $type = new InlineStripType('banner', [
        Heading::make('kop')->tag('h1')->default('Welkom'),
        Text::make('label'),
        Items::make('kaarten', [Heading::make('titel')->tag('h3')]),
        Heading::make('slot'),
    ]);

    expect($type->headingLevels([
        'kaarten' => [['id' => 'a', 'titel' => ['text' => 'Een', 'tag' => 'h1']], ['id' => 'b', 'titel' => 'Twee']],
        'slot' => ['text' => 'Tot ziens', 'tag' => 'span'],
        'weg' => ['text' => 'Oud', 'tag' => 'h1'],
    ]))->toBe(['h1', 'h1', 'h3', 'span'])
        ->and($type->headingLevels(['kop' => null]))->toBe([])
        ->and((new Hero)->headingLevels(validHero()))->toBe([]);
});

it('gives the running text of its fields in their order, a missing one from its default, never of a list', function (): void {
    $type = new InlineStripType('tekst', [
        Text::make('kop'),
        LongText::make('intro')->default("Een standaard.\nMet twee regels."),
        Items::make('kaarten', [LongText::make('tekst')]),
        RichText::make('tekst'),
        LongText::make('leeg'),
    ]);

    expect($type->prose([
        'kop' => 'Welkom',
        'kaarten' => [['id' => 'a', 'tekst' => 'Een kaart.']],
        'tekst' => '<p>Wij trainen op dinsdag.</p>',
        'leeg' => ' ',
    ]))->toBe(["Een standaard.\nMet twee regels.", 'Wij trainen op dinsdag.'])
        ->and($type->prose(['intro' => null]))->toBe([]);
});

/**
 * A strip of three columns with a heading, text, a photo and a number in its third column, and buttons whose kind
 * shows a link or a file, all filled in: the values of a strip stored before its choice hid the third column.
 *
 * @return array<string, mixed>
 */
function filledColumns(string $count): array
{
    return [
        'aantal' => $count,
        'kolom_1' => '<p>Eén</p>',
        'kolom_2' => '<p>Twee</p>',
        'kop_3' => ['text' => 'Drie', 'tag' => 'h1'],
        'kolom_3' => '<p>Een lange tekst in de derde kolom.</p>',
        'foto_3' => 12,
        'leden_3' => 120,
        'knoppen' => [
            ['id' => 'k1', 'tekst' => 'Lid worden', 'soort' => 'bestand', 'link' => ['link' => 7], 'bestand' => 13],
            ['id' => 'k2', 'tekst' => 'Agenda', 'soort' => 'pagina', 'link' => ['link' => 8], 'bestand' => 14],
        ],
    ];
}

it('gives the values a visitor gets: a field the choice hides empty, also with a default and in an item', function (): void {
    $type = new InlineStripType('kolommen', [
        Choice::make('aantal', ['1', '2']),
        Text::make('kop_2')->default('Welkom')->showWhen('aantal', '2'),
        Items::make('knoppen', [Choice::make('soort', ['pagina', 'bestand']), Text::make('adres')->default('/')->showWhen('soort', 'pagina')]),
    ]);

    expect($type->shown(['aantal' => '1', 'knoppen' => [['id' => 'k1', 'soort' => 'bestand'], ['id' => 'k2', 'soort' => 'pagina'], 'geen item']]))->toBe([
        'aantal' => '1',
        'knoppen' => [['id' => 'k1', 'soort' => 'bestand', 'adres' => null], ['id' => 'k2', 'soort' => 'pagina'], 'geen item'],
        'kop_2' => null,
    ])->and($type->shown(['aantal' => '2']))->toBe(['aantal' => '2']);
});

it('renders a field the choice hides as empty, a list as no items, and keeps its key', function (): void {
    $type = new InlineStripType('kolommen', [
        Choice::make('aantal', ['1', '2']),
        Text::make('kop_2')->default('Welkom')->showWhen('aantal', '2'),
        Items::make('kaarten', [Text::make('titel')])->default([['titel' => 'Een']])->showWhen('aantal', '2'),
    ]);

    expect($type->render(['aantal' => '1']))->toBe(['aantal' => '1', 'kop_2' => null, 'kaarten' => []])
        ->and($type->render(['aantal' => '2']))->toBe(['aantal' => '2', 'kop_2' => 'Welkom', 'kaarten' => [['id' => null, 'titel' => 'Een']]]);
});

it('leaves a field the choice hides out of its summary, headings, running text, files and links', function (): void {
    $type = new Columns;
    $two = filledColumns('2');
    $three = filledColumns('3');

    expect($type->summary([...$two, 'kolom_1' => null, 'kolom_2' => null]))->toBe('Lid worden, Agenda')
        ->and($type->summary([...$three, 'kolom_1' => null, 'kolom_2' => null]))->toBe('Drie')
        ->and($type->headingLevels($two))->toBe([])
        ->and($type->headingLevels($three))->toBe(['h1'])
        ->and($type->prose($two))->toBe(['Eén', 'Twee'])
        ->and($type->prose($three))->toBe(['Eén', 'Twee', 'Een lange tekst in de derde kolom.'])
        ->and($type->places($two))->toBe(['knoppen.k1.bestand' => 13])
        ->and($type->places($three))->toBe(['foto_3' => 12, 'knoppen.k1.bestand' => 13])
        ->and($type->media($two))->toBe([13])
        ->and(array_map(static fn (LinkPlace $place): string => $place->path, $type->linkPlaces($two)))->toBe(['knoppen.k2.link']);
});

it('names the text around a place without a field its item hides', function (): void {
    $type = new InlineStripType('galerij', [
        Items::make('fotos', [
            Choice::make('soort', ['foto', 'video']),
            Text::make('onderschrift')->showWhen('soort', 'video'),
            Text::make('bijschrift'),
            Image::make('foto'),
        ]),
    ]);

    expect($type->textAround('fotos.f1.foto', ['fotos' => [['id' => 'f1', 'soort' => 'foto', 'onderschrift' => 'Oud', 'bijschrift' => 'Clubavond']]]))->toBe('Clubavond');
});
