<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Made\CmsPackage\Content\Data\PageSearch;
use Made\CmsPackage\Content\Enums\PageFilter;
use Made\CmsPackage\Content\Enums\PageState;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Cms\PagesAddress;

/**
 * What a search holds, as plain values, so two searches compare by what they look for.
 *
 * @return array<string, mixed>
 */
function searchOf(PageSearch $search): array
{
    return [
        'text' => $search->text,
        'filters' => array_map(static fn (PageFilter $filter): string => $filter->value, $search->filters),
        'states' => array_map(static fn (PageState $state): string => $state->value, $search->states),
        'menus' => $search->menus,
        'types' => $search->types,
        'tags' => $search->tags,
    ];
}

/**
 * @return array<string, mixed>
 */
function readAddress(string $query): array
{
    parse_str($query, $values);

    return searchOf(PagesAddress::read($values));
}

/**
 * @return array<string, mixed>
 */
function emptySearch(): array
{
    return searchOf(new PageSearch);
}

it('reads every list and switch of the address', function (): void {
    expect(readAddress('q=+team+&status[]=live&status[]=hidden&menu[]=main&menu[]=footer&menu[]=no_menu&type[]=team&type[]=no_type&tags[]=3&tags[]=12&attention=1&changes=1'))->toBe([
        'text' => 'team',
        'filters' => ['attention', 'draft'],
        'states' => ['live', 'hidden'],
        'menus' => ['main', 'footer', 'no_menu'],
        'types' => ['team', 'no_type'],
        'tags' => [3, 12],
    ]);
});

it('reads a single value as a list of one', function (): void {
    expect(readAddress('status=draft&menu=footer&type=team&tags=7'))->toBe([
        ...emptySearch(),
        'states' => ['draft'],
        'menus' => ['footer'],
        'types' => ['team'],
        'tags' => [7],
    ]);
});

it('reads each value once', function (): void {
    expect(readAddress('status[]=live&status[]=live&menu[]=footer&menu[]=footer&tags[]=3&tags[]=3'))->toBe([
        ...emptySearch(),
        'states' => ['live'],
        'menus' => ['footer'],
        'tags' => [3],
    ]);
});

it('never refuses its address, but leaves out what is no option', function (string $query): void {
    expect(readAddress($query))->toBe(emptySearch());
})->with([
    'a status it does not know' => ['status[]=zwembad'],
    'a status in capitals' => ['status[]=Live'],
    'a nested list' => ['status[][]=live&menu[][]=footer&type[][]=team&tags[][]=3'],
    'a menu that is no key' => ['menu[]=Footer!'],
    'a key that is too long' => ['type[]='.str_repeat('a', 101)],
    'the marker of another list' => ['menu[]=no_type&type[]=no_menu'],
    'a tag that is no number' => ['tags[]=abc'],
    'a tag of zero' => ['tags[]=0'],
    'a tag below zero' => ['tags[]=-1'],
    'a tag with a sign' => ['tags[]=%2B3'],
    'a switch that is not on' => ['attention=nee&changes=0'],
    'a switch as a list' => ['attention[]=1'],
    'a text as a list' => ['q[]=team'],
    'a filter it does not know' => ['filter=zwembad'],
    'every page' => ['filter=all'],
]);

it('takes a key of a hundred characters', function (): void {
    expect(readAddress('type[]='.str_repeat('a', 100))['types'])->toBe([str_repeat('a', 100)]);
});

it('cuts the text at 255 characters', function (): void {
    expect(mb_strlen(readAddress('q='.str_repeat('é', 300))['text']))->toBe(255);
});

it('reads the filter of before as what it finds now', function (string $filter, array $search): void {
    expect(readAddress('filter='.$filter))->toBe([...emptySearch(), ...$search]);
})->with([
    'live' => ['live', ['states' => ['live']]],
    'hidden' => ['hidden', ['states' => ['hidden']]],
    'draft' => ['draft', ['filters' => ['draft']]],
    'attention' => ['attention', ['filters' => ['attention']]],
]);

it('adds the filter of before to the lists of now', function (): void {
    expect(readAddress('filter=live&status[]=draft&attention=1'))->toBe([...emptySearch(), 'filters' => ['attention'], 'states' => ['draft', 'live']])
        ->and(readAddress('filter=draft&changes=1')['filters'])->toBe(['draft']);
});

it('writes a search in a fixed order, only what it holds', function (): void {
    $search = new PageSearch(text: 'team', filters: [PageFilter::Draft, PageFilter::Attention], states: [PageState::Live], menus: ['footer', PageSearch::NO_MENU], types: ['team'], tags: [3, 12]);

    expect(PagesAddress::query($search))->toBe([
        'q' => 'team',
        'status' => ['live'],
        'menu' => ['footer', 'no_menu'],
        'type' => ['team'],
        'tags' => ['3', '12'],
        'attention' => '1',
        'changes' => '1',
    ])->and(PagesAddress::query(new PageSearch))->toBe([]);
});

it('gives the address as a form of the browser sends it, which reads back as the same search', function (): void {
    $search = new PageSearch(text: 'één “team”', filters: [PageFilter::Draft], states: [PageState::Live, PageState::Hidden], menus: ['footer'], tags: [3]);
    $url = PagesAddress::url($search);

    expect($url)->toBe('/made-cms/pages?q=%C3%A9%C3%A9n+%E2%80%9Cteam%E2%80%9D&status%5B%5D=live&status%5B%5D=hidden&menu%5B%5D=footer&tags%5B%5D=3&changes=1')
        ->and(readAddress(str($url)->after('?')->value()))->toBe(searchOf($search))
        ->and(PagesAddress::url(new PageSearch))->toBe('/made-cms/pages')
        ->and(PageLinks::index())->toBe('/made-cms/pages');
});

it('gives the address without one value, one list or the text', function (): void {
    $search = new PageSearch(text: 'team', filters: [PageFilter::Attention], menus: ['footer', PageSearch::NO_MENU], tags: [3]);

    expect(PagesAddress::without($search, 'menu', 'footer'))->toBe('/made-cms/pages?q=team&menu%5B%5D=no_menu&tags%5B%5D=3&attention=1')
        ->and(PagesAddress::without($search, 'tags', '3'))->toBe('/made-cms/pages?q=team&menu%5B%5D=footer&menu%5B%5D=no_menu&attention=1')
        ->and(PagesAddress::without($search, 'q'))->toBe('/made-cms/pages?menu%5B%5D=footer&menu%5B%5D=no_menu&tags%5B%5D=3&attention=1')
        ->and(PagesAddress::without($search, 'attention'))->toBe('/made-cms/pages?q=team&menu%5B%5D=footer&menu%5B%5D=no_menu&tags%5B%5D=3');
});

it('gives the address with a tag on or off, the rest as it is', function (): void {
    $search = new PageSearch(states: [PageState::Live], tags: [3]);

    expect(PagesAddress::withTag($search, 12))->toBe('/made-cms/pages?status%5B%5D=live&tags%5B%5D=3&tags%5B%5D=12')
        ->and(PagesAddress::withTag($search, 3))->toBe('/made-cms/pages?status%5B%5D=live');
});

it('carries a search along in a form of its own, under screen', function (): void {
    $search = new PageSearch(text: 'team', filters: [PageFilter::Attention], menus: ['footer', PageSearch::NO_MENU]);

    expect(PagesAddress::fields($search))->toBe([
        ['name' => 'screen[q]', 'value' => 'team'],
        ['name' => 'screen[menu][]', 'value' => 'footer'],
        ['name' => 'screen[menu][]', 'value' => 'no_menu'],
        ['name' => 'screen[attention]', 'value' => '1'],
    ])->and(PagesAddress::fields(new PageSearch))->toBe([]);
});

it('keeps the base path of an app in a subdirectory', function (): void {
    app()->instance('request', Request::create('/sub/made-cms/pages', server: [
        'SCRIPT_NAME' => '/sub/index.php',
        'SCRIPT_FILENAME' => '/var/www/sub/index.php',
        'PHP_SELF' => '/sub/index.php',
    ]));

    expect(PagesAddress::url(new PageSearch(menus: ['footer'])))->toBe('/sub/made-cms/pages?menu%5B%5D=footer');
});
