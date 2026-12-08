<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\NewsSearch;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Http\Cms\NewsAddress;

it('reads the text, the statuses and the switches of the address', function (): void {
    $search = NewsAddress::read(['q' => '  open dag ', 'status' => ['planned', 'live'], 'attention' => '1', 'changes' => 'true']);

    expect($search->text)->toBe('open dag')
        ->and($search->states)->toBe([ArticleState::Planned, ArticleState::Live])
        ->and($search->attention)->toBeTrue()
        ->and($search->changes)->toBeTrue();
});

it('leaves out what is no option, and reads a single status as a list of one', function (): void {
    $search = NewsAddress::read(['status' => 'draft', 'attention' => 'nee', 'q' => ['x']]);
    $odd = NewsAddress::read(['status' => ['hidden', 'live', ['x']], 'changes' => ['1']]);

    expect($search->states)->toBe([ArticleState::Draft])
        ->and($search->attention)->toBeFalse()
        ->and($search->text)->toBe('')
        ->and($odd->states)->toBe([ArticleState::Live])
        ->and($odd->changes)->toBeFalse();
});

it('cuts a text at the length of a search', function (): void {
    expect(mb_strlen(NewsAddress::read(['q' => str_repeat('a', 300)])->text))->toBe(NewsAddress::MAX_SEARCH);
});

it('shows a round of articles more for every round in the address, and one round for anything else', function (mixed $shown, int $expected): void {
    expect(NewsAddress::shown(['shown' => $shown]))->toBe($expected);
})->with([
    'nothing' => [null, 50],
    'two rounds' => ['100', 100],
    'the most' => ['5000', 5000],
    'past the most' => ['5050', 50],
    'no whole round' => ['75', 50],
    'none' => ['0', 50],
    'below zero' => ['-50', 50],
    'a word' => ['veel', 50],
    'a list' => [['100'], 50],
]);

it('writes only what the search holds, a list as the browser sends it, and the rounds past the first', function (): void {
    $search = new NewsSearch(text: 'open dag', states: [ArticleState::Live, ArticleState::Draft], attention: true);

    expect(NewsAddress::url(new NewsSearch))->toBe('/made-cms/news')
        ->and(NewsAddress::url($search))->toBe('/made-cms/news?q=open+dag&status%5B%5D=live&status%5B%5D=draft&attention=1')
        ->and(NewsAddress::url(new NewsSearch(changes: true), 100))->toBe('/made-cms/news?changes=1&shown=100');
});

it('leaves one value out of the address, back at the first round', function (): void {
    $search = new NewsSearch(text: 'open', states: [ArticleState::Live, ArticleState::Draft], attention: true, changes: true);

    expect(NewsAddress::without($search, 'status', 'live'))->toBe('/made-cms/news?q=open&status%5B%5D=draft&attention=1&changes=1')
        ->and(NewsAddress::without($search, 'attention'))->toBe('/made-cms/news?q=open&status%5B%5D=live&status%5B%5D=draft&changes=1')
        ->and(NewsAddress::without($search, 'q'))->toBe('/made-cms/news?status%5B%5D=live&status%5B%5D=draft&attention=1&changes=1');
});

it('shows one round more', function (): void {
    expect(NewsAddress::more(new NewsSearch(states: [ArticleState::Live]), 50))->toBe('/made-cms/news?status%5B%5D=live&shown=100')
        ->and(NewsAddress::more(new NewsSearch, 100))->toBe('/made-cms/news?shown=150');
});
