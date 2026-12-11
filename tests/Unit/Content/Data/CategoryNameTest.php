<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\CategoryName;
use Made\CmsPackage\Content\Exceptions\CategoryNameTooLong;
use Made\CmsPackage\Content\Exceptions\InvalidCategoryName;

it('keeps the name as an editor typed it, with its spaces squished', function (string $raw, string $expected): void {
    expect(CategoryName::fromString($raw)->value)->toBe($expected);
})->with([
    'as typed' => ['Jeugd', 'Jeugd'],
    'surrounding spaces' => ['  Clubnieuws ', 'Clubnieuws'],
    'spaces between words' => ["Eerste   \t elftal", 'Eerste elftal'],
]);

it('gives names that differ only in capitals the same key', function (): void {
    expect(CategoryName::fromString('Jeugd')->key())->toBe(CategoryName::fromString('JEUGD')->key())
        ->and(CategoryName::fromString(' jeugd ')->key())->toBe(CategoryName::fromString('Jeugd')->key())
        ->and(CategoryName::fromString('Café')->key())->not->toBe(CategoryName::fromString('Cafe')->key());
});

it('makes a slug for an address of the site from the name', function (string $name, string $slug): void {
    expect(CategoryName::fromString($name)->slug())->toBe($slug);
})->with([
    'one word' => ['Jeugd', 'jeugd'],
    'words' => ['Eerste elftal', 'eerste-elftal'],
    'accents' => ['Café & clubhuis', 'cafe-clubhuis'],
    'only signs' => ['!!!', 'categorie'],
]);

it('refuses a name with nothing in it', function (string $raw): void {
    expect(fn (): CategoryName => CategoryName::fromString($raw))->toThrow(InvalidCategoryName::class);
})->with(['empty' => [''], 'spaces' => ['   ']]);

it('keeps a name of the longest length and refuses a longer one, counted in letters', function (): void {
    expect(CategoryName::fromString(str_repeat('é', CategoryName::MAX_LENGTH))->value)->toBe(str_repeat('é', 40))
        ->and(fn (): CategoryName => CategoryName::fromString(str_repeat('é', 41)))->toThrow(CategoryNameTooLong::class);
});
