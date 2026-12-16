<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkPlace;
use Made\CmsPackage\Content\Enums\LinkTextSource;
use Made\CmsPackage\Content\Strips\Fields\Button;
use Made\CmsPackage\Content\Strips\Fields\Link;

it('validates a link as a destination with how it opens here', function (): void {
    $rules = Link::make('gaat_naar')->rules('gaat_naar');

    expect($rules)->toHaveKeys(['gaat_naar'])
        ->and(array_slice($rules['gaat_naar'], 0, 2))->toBe(['nullable', 'array:page,strip,url,email,subject,tel,file,link,new_tab,rel'])
        ->and($rules['gaat_naar'][2])->toBeInstanceOf(Closure::class);
});

it('stores a destination in one form, with how it opens here', function (mixed $value, mixed $stored): void {
    expect(Link::make('gaat_naar')->normalize($value))->toBe($stored);
})->with([
    'a page by its id' => [['page' => '12'], ['page' => 12]],
    'an address without the spaces around it' => [['url' => ' /lid-worden '], ['url' => '/lid-worden']],
    'an email as its address' => [['email' => ' Info@Example.com ', 'subject' => 'Lid worden'], ['url' => 'mailto:info@example.com?subject=Lid%20worden']],
    'a phone number as its digits' => [['tel' => '078 613 00 00'], ['url' => 'tel:0786130000']],
    'a destination with a new tab and its rel in order' => [['link' => '7', 'new_tab' => '1', 'rel' => ['ugc', 'nofollow', 'ugc', 'onbekend']], ['link' => 7, 'new_tab' => true, 'rel' => ['nofollow', 'ugc']]],
    'a page in the same tab' => [['page' => 3, 'new_tab' => false], ['page' => 3, 'new_tab' => false]],
    'nothing' => [null, null],
    'what is no destination' => [['url' => 'javascript:alert(1)'], ['url' => 'javascript:alert(1)']],
]);

it('gives the place of its link with the summary around it as its text, else its label', function (): void {
    $link = Link::make('gaat_naar')->label('Gaat naar');

    expect($link->linkPlaces(['page' => 3], 'kaarten.k1.gaat_naar', 'Jeugd'))->toEqual([new LinkPlace('kaarten.k1.gaat_naar', ['page' => 3], 'Jeugd', LinkTextSource::Summary)])
        ->and($link->linkPlaces(['page' => 3], 'gaat_naar', null))->toEqual([new LinkPlace('gaat_naar', ['page' => 3], 'Gaat naar', LinkTextSource::Label)])
        ->and($link->linkPlaces(null, 'gaat_naar', 'Jeugd'))->toBe([]);
});

it('gives the place of the link of a button with the text of the button', function (): void {
    $button = Button::make('knop');

    expect($button->linkPlaces(['text' => 'Lid worden', 'link' => ['page' => 3]], 'knop', 'Speel mee'))->toEqual([new LinkPlace('knop.link', ['page' => 3], 'Lid worden', LinkTextSource::Button)])
        ->and($button->linkPlaces(['text' => '', 'link' => ['page' => 3]], 'knop', 'Speel mee'))->toEqual([new LinkPlace('knop.link', ['page' => 3], 'Speel mee', LinkTextSource::Summary)])
        ->and($button->linkPlaces(['text' => 'Lid worden'], 'knop', null))->toBe([]);
});

it('hands its link to a map, and a button only its link', function (): void {
    $map = static fn (array $link): array => ['link' => 9];

    expect(Link::make('gaat_naar')->mapLinks(['page' => 3], $map))->toBe(['link' => 9])
        ->and(Link::make('gaat_naar')->mapLinks(null, $map))->toBeNull()
        ->and(Button::make('knop')->mapLinks(['text' => 'Lid worden', 'link' => ['page' => 3]], $map))->toBe(['text' => 'Lid worden', 'link' => ['link' => 9]])
        ->and(Button::make('knop')->mapLinks(['text' => 'Lid worden'], $map))->toBe(['text' => 'Lid worden']);
});

it('validates a button as a text and a link', function (): void {
    $rules = Button::make('knop')->required()->rules('knop');

    expect(array_keys($rules))->toBe(['knop', 'knop.text', 'knop.link'])
        ->and($rules['knop'])->toBe(['required', 'array:text,link'])
        ->and($rules['knop.text'])->toBe(['required_with:knop', 'string', 'max:255'])
        ->and(array_slice($rules['knop.link'], 0, 2))->toBe(['required_with:knop', 'array:page,strip,url,email,subject,tel,file,link,new_tab,rel'])
        ->and($rules['knop.link'][2])->toBeInstanceOf(Closure::class);
});

it('labels the text and the link of a button', function (): void {
    expect(Button::make('knop')->attributes('knop'))->toBe([
        'knop' => 'Knop',
        'knop.text' => 'Tekst',
        'knop.link' => 'Gaat naar',
    ]);
});

it('stores the link of a button like a link', function (): void {
    expect(Button::make('knop')->normalize(['text' => 'Lid worden', 'link' => ['page' => '3']]))
        ->toBe(['text' => 'Lid worden', 'link' => ['page' => 3]]);
});

it('renders a destination as where it goes and how it opens there', function (): void {
    $links = new LinkDestinations([7 => 'https://www.nttb.nl', 8 => '/lid-worden', 9 => null], [7 => new LinkOptions(true, []), 8 => new LinkOptions(false, []), 9 => new LinkOptions(false, [])]);
    $link = Link::make('gaat_naar');

    expect($link->render(['link' => 7], null, $links))->toBe(['href' => 'https://www.nttb.nl', 'target' => '_blank', 'rel' => 'noopener'])
        ->and($link->render(['link' => 7, 'new_tab' => false, 'rel' => ['nofollow', 'sponsored']], null, $links))->toBe(['href' => 'https://www.nttb.nl', 'target' => null, 'rel' => 'nofollow sponsored'])
        ->and($link->render(['link' => 8, 'new_tab' => true, 'rel' => ['ugc']], null, $links))->toBe(['href' => '/lid-worden', 'target' => '_blank', 'rel' => 'noopener ugc'])
        ->and($link->render(['link' => 9], null, $links))->toBeNull()
        ->and($link->render(['link' => 10], null, $links))->toBeNull()
        ->and($link->render(['link' => 7]))->toBeNull();
});

it('renders a link stored before it had a destination as its destination would', function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    $links = new LinkDestinations(pagePaths: [3 => '/over-ons']);
    $link = Link::make('gaat_naar');

    expect($link->render(['url' => '/lid-worden']))->toBe(['href' => '/lid-worden', 'target' => null, 'rel' => null])
        ->and($link->render(['url' => 'mailto:info@example.com']))->toBe(['href' => 'mailto:info@example.com', 'target' => null, 'rel' => null])
        ->and($link->render(['url' => 'https://www.nttb.nl', 'rel' => ['nofollow']]))->toBe(['href' => 'https://www.nttb.nl', 'target' => '_blank', 'rel' => 'noopener nofollow'])
        ->and($link->render(['page' => 3], null, $links))->toBe(['href' => '/over-ons', 'target' => null, 'rel' => null])
        ->and($link->render(['page' => 4], null, $links))->toBeNull();
});

it('renders no link as null', function (mixed $value): void {
    expect(Link::make('gaat_naar')->render($value))->toBeNull();
})->with([
    'nothing' => [null],
    'no array' => ['/lid-worden'],
    'no target' => [['page' => null]],
    'an empty address' => [['url' => '']],
]);

it('renders an address the validation would refuse as null, also when it never passed the validation', function (string $url): void {
    expect(Link::make('gaat_naar')->render(['url' => $url]))->toBeNull()
        ->and(Button::make('knop')->render(['text' => 'Klik', 'link' => ['url' => $url]]))->toBeNull();
})->with([
    'a script' => ['javascript:alert(1)'],
    'a script in capitals' => ['JavaScript:alert(1)'],
    'a script behind a tab' => ["java\tscript:alert(1)"],
    'a script behind spaces' => ['  javascript:alert(1)'],
    'data' => ['data:text/html,<script>alert(1)</script>'],
    'another site without a scheme' => ['//example.com'],
    'another site behind a backslash' => ['/\\example.com'],
    'no scheme' => ['example.com'],
    'too long' => ['https://example.com/'.str_repeat('a', 2048)],
]);

it('renders a button as its text and its link', function (): void {
    expect(Button::make('knop')->render(['text' => 'Lid worden', 'link' => ['url' => '/lid-worden']]))
        ->toBe(['text' => 'Lid worden', 'link' => ['href' => '/lid-worden', 'target' => null, 'rel' => null]]);
});

it('renders a button without a text or a link as null', function (mixed $value): void {
    expect(Button::make('knop')->render($value))->toBeNull();
})->with([
    'nothing' => [null],
    'no array' => ['Lid worden'],
    'no text' => [['link' => ['url' => '/lid-worden']]],
    'an empty text' => [['text' => '', 'link' => ['url' => '/lid-worden']]],
    'no link' => [['text' => 'Lid worden']],
    'an empty link' => [['text' => 'Lid worden', 'link' => null]],
]);
