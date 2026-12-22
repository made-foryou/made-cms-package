<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Data\FormKey;

it('takes a key as it makes them itself', function (string $key): void {
    expect(FormKey::isValid($key))->toBeTrue();
})->with([
    'a word' => ['contact'],
    'words with hyphens' => ['proefles-aanvragen'],
    'digits' => ['aanmelden-2026-2'],
    'the longest' => [str_repeat('a', 60)],
]);

it('refuses a key it would never make', function (string $key): void {
    expect(FormKey::isValid($key))->toBeFalse();
})->with([
    'empty' => [''],
    'a capital' => ['Contact'],
    'a space' => ['proefles aanvragen'],
    'an underscore' => ['proefles_aanvragen'],
    'a letter with an accent' => ['café'],
    'a hyphen at the start' => ['-contact'],
    'a hyphen at the end' => ['contact-'],
    'two hyphens' => ['proefles--aanvragen'],
    'a line break at the end' => ["contact\n"],
    'too long' => [str_repeat('a', 61)],
]);

it('takes every key it makes from a text', function (string $text): void {
    expect(FormKey::isValid(FormKey::fromText($text, 'formulier')->firstFree(['contact' => true])))->toBeTrue();
})->with(['Contact', 'Proefles aanvragen!', 'Café & bar', '???', str_repeat('aanmelden ', 10)]);
