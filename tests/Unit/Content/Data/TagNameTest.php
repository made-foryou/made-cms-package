<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Exceptions\InvalidTagName;
use Made\CmsPackage\Content\Exceptions\TagNameTooLong;

it('keeps the name as an editor typed it, with its spaces squished', function (string $raw, string $expected): void {
    expect(TagName::fromString($raw)->value)->toBe($expected);
})->with([
    'as typed' => ['Actie', 'Actie'],
    'surrounding spaces' => ['  Nakijken ', 'Nakijken'],
    'spaces between words' => ["Zomer   \t actie", 'Zomer actie'],
    'accents' => ['Café', 'Café'],
]);

it('gives names that differ only in capitals the same key', function (): void {
    expect(TagName::fromString('Actie')->key())->toBe(TagName::fromString('ACTIE')->key())
        ->and(TagName::fromString(' actie ')->key())->toBe(TagName::fromString('Actie')->key())
        ->and(TagName::fromString('Café')->key())->toBe(TagName::fromString('CAFÉ')->key());
});

it('gives other names another key, also when only an accent differs', function (): void {
    expect(TagName::fromString('Actie')->key())->not->toBe(TagName::fromString('Acties')->key())
        ->and(TagName::fromString('Café')->key())->not->toBe(TagName::fromString('Cafe')->key());
});

it('makes a key of 64 characters, whatever the length of the name', function (string $name): void {
    expect(TagName::fromString($name)->key())->toMatch('/^[0-9a-f]{64}$/');
})->with(['short' => ['a'], 'longest' => [str_repeat('é', TagName::MAX_LENGTH)]]);

it('refuses a name with nothing in it', function (string $raw): void {
    expect(fn (): TagName => TagName::fromString($raw))->toThrow(InvalidTagName::class);
})->with(['empty' => [''], 'spaces' => ['   ']]);

it('keeps a name of the longest length, counted in letters', function (): void {
    expect(TagName::fromString(str_repeat('é', 40))->value)->toBe(str_repeat('é', 40));
});

it('refuses a name longer than the longest length', function (): void {
    expect(fn (): TagName => TagName::fromString(str_repeat('a', 41)))->toThrow(TagNameTooLong::class);
});
