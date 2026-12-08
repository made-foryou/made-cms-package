<?php

declare(strict_types=1);

use Made\CmsPackage\Http\Cms\AddressQuery;

it('reads a text without the spaces around it, cut at its length, and nothing else as a text', function (): void {
    expect(AddressQuery::text(['q' => '  open dag  '], 'q', 255))->toBe('open dag')
        ->and(AddressQuery::text(['q' => 'abcdef'], 'q', 3))->toBe('abc')
        ->and(AddressQuery::text(['q' => ['open']], 'q', 255))->toBe('')
        ->and(AddressQuery::text([], 'q', 255))->toBe('');
});

it('reads a switch as on only when it says so', function (mixed $value, bool $on): void {
    expect(AddressQuery::isOn(['attention' => $value], 'attention'))->toBe($on);
})->with([['1', true], ['true', true], ['on', true], ['0', false], ['nee', false], [['1'], false], [null, false]]);

it('reads the values of a key each once, a single value as a list of one, without a nested list', function (): void {
    expect(AddressQuery::values(['status' => ['live', 'draft', 'live', ['x']]], 'status'))->toBe(['live', 'draft'])
        ->and(AddressQuery::values(['status' => 'live'], 'status'))->toBe(['live'])
        ->and(AddressQuery::values([], 'status'))->toBe([]);
});

it('keeps only what holds something', function (): void {
    expect(AddressQuery::filled(['q' => '', 'status' => [], 'attention' => '1', 'type' => ['team']]))
        ->toBe(['attention' => '1', 'type' => ['team']]);
});
