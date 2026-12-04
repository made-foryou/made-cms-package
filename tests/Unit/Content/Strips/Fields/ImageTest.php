<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Data\MediaFiles;
use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Strips\Fields\Image;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;

/**
 * @param  list<array{url: string, width: int, height: int}>  $variants
 */
function mediaFile(int $id, MediaKind $kind = MediaKind::Image, ?string $alt = null, ?float $focalX = null, ?float $focalY = null, ?int $width = 1600, ?int $height = 1067, array $variants = []): MediaFile
{
    return new MediaFile(
        id: $id,
        kind: $kind,
        url: "https://example.com/storage/media/{$id}/teamfoto.webp",
        thumb: "https://example.com/storage/media/{$id}/thumb.webp",
        name: 'teamfoto',
        mime: 'image/webp',
        size: 412_000,
        width: $width,
        height: $height,
        alt: $alt,
        focalX: $focalX,
        focalY: $focalY,
        folder: null,
        variants: $variants,
    );
}

it('is an image the side panel knows by its type', function (): void {
    $image = Image::make('foto')->label('Achtergrondfoto')->hint('Minimaal 1600 px breed.')->required();

    expect($image->type())->toBe('image')
        ->and($image->describe())->toBe([
            'key' => 'foto',
            'type' => 'image',
            'label' => 'Achtergrondfoto',
            'hint' => 'Minimaal 1600 px breed.',
            'required' => true,
            'default' => null,
            'show_when' => null,
        ]);
});

it('validates the id of a file as present or empty, and then as an image of the library', function (): void {
    $rules = Image::make('foto')->rules('foto');
    $required = Image::make('foto')->required()->rules('foto');

    expect(array_keys($rules))->toBe(['foto'])
        ->and($rules['foto'][0])->toBe('nullable')
        ->and($rules['foto'][1])->toBeInstanceOf(Closure::class)
        ->and($required['foto'][0])->toBe('required');
});

it('stores the id of a file as a number, and anything else as no image', function (mixed $value, ?int $stored): void {
    expect(Image::make('foto')->normalize($value))->toBe($stored);
})->with([
    'a number' => [12, 12],
    'a number as text' => ['12', 12],
    'nothing' => [null, null],
    'an empty text' => ['', null],
    'a text' => ['teamfoto', null],
    'a negative number' => [-3, null],
    'zero' => [0, null],
    'a value of another field type' => [['url' => '/photos/hero.jpg', 'alt' => ''], null],
]);

it('gives the id of the file it holds', function (): void {
    expect(Image::make('foto')->media(12))->toBe([12])
        ->and(Image::make('foto')->media('12'))->toBe([12])
        ->and(Image::make('foto')->media(null))->toBe([])
        ->and(Image::make('foto')->media('teamfoto'))->toBe([]);
});

it('gives the files of the images in every item of a list, and nothing for fields without a file', function (): void {
    $items = Items::make('kaarten', [Text::make('titel'), Image::make('icoon')]);

    expect($items->media([['titel' => 'Een', 'icoon' => 4], ['titel' => 'Twee'], ['icoon' => '9'], 'geen item']))->toBe([4, 9])
        ->and($items->media(null))->toBe([])
        ->and(Text::make('titel')->media('12'))->toBe([]);
});

it('gives the files of a strip once, in the order of its fields', function (): void {
    $type = new InlineStripType('hero', [
        Image::make('foto'),
        Items::make('kaarten', [Image::make('icoon')]),
        Image::make('logo'),
    ]);

    expect($type->media(['foto' => 3, 'kaarten' => [['icoon' => 5], ['icoon' => 3]], 'logo' => null, 'oud' => 7]))->toBe([3, 5]);
});

it('gives the file it holds by the path of its place', function (): void {
    expect(Image::make('foto')->places(12, 'foto'))->toBe(['foto' => 12])
        ->and(Image::make('foto')->places('12', 'foto'))->toBe(['foto' => 12])
        ->and(Image::make('foto')->places(null, 'foto'))->toBe([])
        ->and(Image::make('foto')->places('teamfoto', 'foto'))->toBe([])
        ->and(Text::make('titel')->places('12', 'titel'))->toBe([]);
});

it('gives the files in the items of a list by the id of the item, also when an item holds the same file', function (): void {
    $items = Items::make('kaarten', [Text::make('titel'), Image::make('icoon')]);

    expect($items->places([['id' => 'a', 'icoon' => 4], ['id' => 'b', 'titel' => 'Twee'], ['id' => 'c', 'icoon' => '4'], 'geen item'], 'kaarten'))
        ->toBe(['kaarten.a.icoon' => 4, 'kaarten.c.icoon' => 4])
        ->and($items->places(null, 'kaarten'))->toBe([]);
});

it('gives the files of an item without a usable id by its position in the list', function (): void {
    $items = Items::make('kaarten', [Image::make('icoon')]);

    expect($items->places([['icoon' => 4], ['id' => '', 'icoon' => 5], ['id' => 'met.punt', 'icoon' => 6], ['id' => 'd', 'icoon' => 7]], 'kaarten'))
        ->toBe(['kaarten.0.icoon' => 4, 'kaarten.1.icoon' => 5, 'kaarten.2.icoon' => 6, 'kaarten.d.icoon' => 7]);
});

it('keeps the place of a file in an item when the item moves', function (): void {
    $items = Items::make('kaarten', [Image::make('icoon')]);

    expect($items->places([['id' => 'b', 'icoon' => 5], ['id' => 'a', 'icoon' => 4]], 'kaarten'))
        ->toBe(['kaarten.b.icoon' => 5, 'kaarten.a.icoon' => 4]);
});

it('gives every place of a strip that holds a file, in the order of its fields, without fields it no longer has', function (): void {
    $type = new InlineStripType('hero', [
        Image::make('foto'),
        Items::make('kaarten', [Image::make('icoon')]),
        Image::make('logo'),
    ]);

    expect($type->places(['foto' => 3, 'kaarten' => [['id' => 'a', 'icoon' => 5], ['id' => 'b', 'icoon' => 3]], 'logo' => null, 'oud' => 7]))
        ->toBe(['foto' => 3, 'kaarten.a.icoon' => 5, 'kaarten.b.icoon' => 3]);
});

it('names a place by the labels of its field, an item of a list by its label and its number in the values', function (): void {
    $type = new InlineStripType('fotorij', [
        Image::make('foto')->label('Achtergrondfoto'),
        Items::make('fotos', [Text::make('titel'), Image::make('afbeelding')])->itemLabel('Foto'),
        Items::make('kaarten', [Image::make('icoon')]),
    ]);
    $values = [
        'foto' => 1,
        'fotos' => [['id' => 'x', 'titel' => 'Een'], ['id' => 'y'], ['id' => 'z', 'afbeelding' => 2]],
        'kaarten' => [['icoon' => 3]],
    ];

    expect($type->placeLabels('foto', $values))->toBe(['Achtergrondfoto'])
        ->and($type->placeLabels('fotos.z.afbeelding', $values))->toBe(['Foto 3', 'Afbeelding'])
        ->and($type->placeLabels('kaarten.0.icoon', $values))->toBe(['Item 1', 'Icoon']);
});

it('numbers an item by its place in the values it gets, so a moved item gets its new number', function (): void {
    $type = new InlineStripType('fotorij', [Items::make('fotos', [Image::make('afbeelding')])->itemLabel('Foto')]);

    expect($type->placeLabels('fotos.z.afbeelding', ['fotos' => [['id' => 'z'], ['id' => 'y']]]))->toBe(['Foto 1', 'Afbeelding'])
        ->and($type->placeLabels('fotos.z.afbeelding', ['fotos' => [['id' => 'y'], ['id' => 'z']]]))->toBe(['Foto 2', 'Afbeelding']);
});

it('has no labels for a place that is no field of the type or no item of the values', function (string $path): void {
    $type = new InlineStripType('fotorij', [
        Image::make('foto'),
        Items::make('fotos', [Image::make('afbeelding')]),
    ]);

    expect($type->placeLabels($path, ['foto' => 1, 'fotos' => [['id' => 'x', 'afbeelding' => 2]]]))->toBeNull();
})->with([
    'a field it no longer has' => ['logo'],
    'a field in a list it no longer has' => ['fotos.x.logo'],
    'an item the list does not hold' => ['fotos.weg.afbeelding'],
    'an item by a position it does not hold' => ['fotos.3.afbeelding'],
    'a list without an item' => ['fotos'],
    'a field below a field' => ['foto.0.afbeelding'],
    'nothing' => [''],
]);

it('renders the file as its url, alt text, size and focal point', function (): void {
    $files = new MediaFiles([12 => mediaFile(12, alt: 'Het eerste team', focalX: 0.25, focalY: 0.75)]);

    expect(Image::make('foto')->render(12, $files))->toBe([
        'url' => 'https://example.com/storage/media/12/teamfoto.webp',
        'alt' => 'Het eerste team',
        'width' => 1600,
        'height' => 1067,
        'focal' => ['x' => 0.25, 'y' => 0.75],
        'variants' => [],
        'srcset' => null,
    ]);
});

it('renders the narrower sizes of the file as a list and as a srcset that ends with the file itself', function (): void {
    $files = new MediaFiles([12 => mediaFile(12, width: 1600, height: 1000, variants: [
        ['url' => 'https://example.com/storage/media/12/480w.webp', 'width' => 480, 'height' => 300],
        ['url' => 'https://example.com/storage/media/12/960w.webp', 'width' => 960, 'height' => 600],
    ])]);

    $rendered = Image::make('foto')->render(12, $files);

    expect($rendered['variants'] ?? null)->toBe([
        ['url' => 'https://example.com/storage/media/12/480w.webp', 'width' => 480, 'height' => 300],
        ['url' => 'https://example.com/storage/media/12/960w.webp', 'width' => 960, 'height' => 600],
    ])->and($rendered['srcset'] ?? null)->toBe(
        'https://example.com/storage/media/12/480w.webp 480w, https://example.com/storage/media/12/960w.webp 960w, https://example.com/storage/media/12/teamfoto.webp 1600w',
    )->and($rendered['url'] ?? null)->toBe('https://example.com/storage/media/12/teamfoto.webp');
});

it('renders no srcset for a file without a width, whatever sizes it holds', function (): void {
    $files = new MediaFiles([12 => mediaFile(12, width: null, height: null, variants: [
        ['url' => 'https://example.com/storage/media/12/480w.webp', 'width' => 480, 'height' => 300],
    ])]);

    expect(Image::make('foto')->render(12, $files))->toHaveKey('srcset', null);
});

it('renders a file without an alt text with an empty one and without a focal point at the centre', function (): void {
    $files = new MediaFiles([12 => mediaFile(12, width: null, height: null)]);

    expect(Image::make('foto')->render('12', $files))->toBe([
        'url' => 'https://example.com/storage/media/12/teamfoto.webp',
        'alt' => '',
        'width' => null,
        'height' => null,
        'focal' => ['x' => 0.5, 'y' => 0.5],
        'variants' => [],
        'srcset' => null,
    ]);
});

it('renders no image as null', function (mixed $value, MediaFiles $files): void {
    expect(Image::make('foto')->render($value, $files))->toBeNull();
})->with([
    'no value' => [null, new MediaFiles([12 => mediaFile(12)])],
    'a file that is gone' => [13, new MediaFiles([12 => mediaFile(12)])],
    'a file that is no image' => [12, new MediaFiles([12 => mediaFile(12, kind: MediaKind::Document)])],
    'a value of another field type' => [['url' => '/photos/hero.jpg'], new MediaFiles([12 => mediaFile(12)])],
]);

it('renders an image as null when it is not given the files of the library', function (): void {
    expect(Image::make('foto')->render(12))->toBeNull();
});

it('renders the images of a strip and of its items from the files it is given', function (): void {
    $type = new InlineStripType('hero', [Image::make('foto'), Items::make('kaarten', [Image::make('icoon')])]);
    $files = new MediaFiles([3 => mediaFile(3), 5 => mediaFile(5)]);

    $rendered = $type->render(['foto' => 3, 'kaarten' => [['id' => 'a', 'icoon' => 5], ['id' => 'b', 'icoon' => 6]]], $files);

    expect($rendered['foto']['url'] ?? null)->toBe('https://example.com/storage/media/3/teamfoto.webp')
        ->and($rendered['kaarten'][0]['icoon']['url'] ?? null)->toBe('https://example.com/storage/media/5/teamfoto.webp')
        ->and($rendered['kaarten'][1]['icoon'])->toBeNull();
});

it('has nothing to sum up', function (): void {
    expect(Image::make('foto')->summary(12))->toBeNull();
});
