<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkKind;

beforeEach(function (): void {
    config(['app.url' => 'https://www.ttvmerwestad.nl']);
});

it('reads a destination from the way a field takes it', function (mixed $value, LinkKind $kind, ?string $href, array $input): void {
    $target = LinkTarget::from($value);

    expect($target?->kind)->toBe($kind)
        ->and($target?->href())->toBe($href)
        ->and($target?->input())->toBe($input);
})->with([
    'a page' => [['page' => 12], LinkKind::Page, null, ['page' => 12]],
    'a page as a string' => [['page' => '12'], LinkKind::Page, null, ['page' => 12]],
    'a strip on a page' => [['page' => 12, 'strip' => '3f2a9c1e-7b4d-4c1a-9e3b-2d5f6a7b8c9d'], LinkKind::Strip, null, ['page' => 12, 'strip' => '3f2a9c1e-7b4d-4c1a-9e3b-2d5f6a7b8c9d']],
    'a page without a strip' => [['page' => 12, 'strip' => null], LinkKind::Page, null, ['page' => 12]],
    'a file' => [['file' => 5], LinkKind::File, null, ['file' => 5]],
    'a file as a string' => [['file' => '5'], LinkKind::File, null, ['file' => 5]],
    'an address' => [['url' => ' https://www.nttb.nl/competitie '], LinkKind::Address, 'https://www.nttb.nl/competitie', ['url' => 'https://www.nttb.nl/competitie']],
    'a path on the site' => [['url' => '/lid-worden'], LinkKind::Address, '/lid-worden', ['url' => '/lid-worden']],
    'an anchor' => [['url' => '#over-ons'], LinkKind::Address, '#over-ons', ['url' => '#over-ons']],
    'an email' => [['email' => ' Info@TTVMerwestad.nl ', 'subject' => ' Lid worden '], LinkKind::Email, 'mailto:info@ttvmerwestad.nl?subject=Lid%20worden', ['url' => 'mailto:info@ttvmerwestad.nl?subject=Lid%20worden']],
    'an email without a subject' => [['email' => 'info@ttvmerwestad.nl', 'subject' => ''], LinkKind::Email, 'mailto:info@ttvmerwestad.nl', ['url' => 'mailto:info@ttvmerwestad.nl']],
    'a mailto address' => [['url' => 'mailto:info@ttvmerwestad.nl?subject=Lid%20worden'], LinkKind::Email, 'mailto:info@ttvmerwestad.nl?subject=Lid%20worden', ['url' => 'mailto:info@ttvmerwestad.nl?subject=Lid%20worden']],
    'a mailto address with more than a subject' => [['url' => 'mailto:info@ttvmerwestad.nl?cc=bestuur@ttvmerwestad.nl'], LinkKind::Address, 'mailto:info@ttvmerwestad.nl?cc=bestuur@ttvmerwestad.nl', ['url' => 'mailto:info@ttvmerwestad.nl?cc=bestuur@ttvmerwestad.nl']],
    'a phone number' => [['tel' => '+31 (0)78 613-00-00'], LinkKind::Phone, 'tel:+310786130000', ['url' => 'tel:+310786130000']],
    'a tel address' => [['url' => 'tel:078-613-00-00'], LinkKind::Phone, 'tel:0786130000', ['url' => 'tel:0786130000']],
]);

it('reads nothing from what is no destination', function (mixed $value): void {
    expect(LinkTarget::from($value))->toBeNull();
})->with([
    'not an array' => ['https://www.nttb.nl'],
    'nothing' => [[]],
    'a page and an address' => [['page' => 12, 'url' => '/lid-worden']],
    'no page id' => [['page' => 'twaalf']],
    'no file id' => [['file' => 'reglement.pdf']],
    'a file and a page' => [['file' => 5, 'page' => 12]],
    'a subject with a file' => [['file' => 5, 'subject' => 'Lid worden']],
    'a strip without a page' => [['strip' => 'a']],
    'a strip with an address' => [['url' => '/teams', 'strip' => 'a']],
    'an empty strip' => [['page' => 12, 'strip' => '']],
    'a strip that is no id' => [['page' => 12, 'strip' => 'over ons']],
    'a strip id that is too long' => [['page' => 12, 'strip' => str_repeat('a', 65)]],
    'two slashes' => [['url' => '//evil.example']],
    'a backslash after the slash' => [['url' => '/\\evil.example']],
    'javascript' => [['url' => 'javascript:alert(1)']],
    'a space' => [['url' => '/lid worden']],
    'too long' => [['url' => 'https://example.org/'.str_repeat('a', 2048)]],
    'no email address' => [['email' => 'info']],
    'a subject without an email' => [['subject' => 'Lid worden']],
    'a subject that is too long' => [['email' => 'info@ttvmerwestad.nl', 'subject' => str_repeat('a', 256)]],
    'letters in a phone number' => [['tel' => '078 TAFELS']],
    'too few digits' => [['tel' => '12']],
]);

it('opens an address on another site and a file in a new tab, and everything else in the same one', function (array $value, bool $newTab): void {
    expect(LinkTarget::from($value)?->defaults())->toEqual(new LinkOptions($newTab, []));
})->with([
    'another site' => [['url' => 'https://www.nttb.nl'], true],
    'a file' => [['file' => 5], true],
    'this site' => [['url' => 'https://ttvmerwestad.nl/teams'], false],
    'a path on this site' => [['url' => '/teams'], false],
    'a page' => [['page' => 3], false],
    'a strip on a page' => [['page' => 3, 'strip' => 'a'], false],
    'an email' => [['email' => 'info@ttvmerwestad.nl'], false],
    'a phone number' => [['tel' => '0786130000'], false],
]);

it('reads an address on this site from its root', function (array $value, ?string $onSite): void {
    expect(LinkTarget::from($value)?->onSite())->toBe($onSite);
})->with([
    'a path' => [['url' => '/teams?jaar=2026#jeugd'], '/teams?jaar=2026#jeugd'],
    'this site' => [['url' => 'https://ttvmerwestad.nl/teams'], '/teams'],
    'this site with www and capitals' => [['url' => 'HTTP://WWW.TTVmerwestad.nl/Teams'], '/Teams'],
    'the home page of this site' => [['url' => 'https://ttvmerwestad.nl'], '/'],
    'a query at the root of this site' => [['url' => 'https://ttvmerwestad.nl?x=1'], '/?x=1'],
    'another site' => [['url' => 'https://www.nttb.nl/teams'], null],
    'a site whose name ends like this one' => [['url' => 'https://nietttvmerwestad.nl/teams'], null],
    'an anchor' => [['url' => '#jeugd'], null],
    'a page' => [['page' => 3], null],
    'a strip on a page' => [['page' => 3, 'strip' => 'a'], null],
    'a file' => [['file' => 3], null],
    'an email' => [['email' => 'info@ttvmerwestad.nl'], null],
]);

it('keys a destination by what it is, so the same one is found again', function (): void {
    $key = LinkTarget::from(['url' => 'mailto:info@ttvmerwestad.nl?subject=Lid%20worden'])?->key();

    expect($key)->toHaveLength(64)
        ->toBe(LinkTarget::from(['email' => 'INFO@ttvmerwestad.nl', 'subject' => 'Lid worden'])?->key())
        ->not->toBe(LinkTarget::from(['email' => 'info@ttvmerwestad.nl'])?->key())
        ->and(LinkTarget::from(['page' => 3])?->key())->not->toBe(LinkTarget::from(['url' => '/3'])?->key())
        ->and(LinkTarget::from(['file' => 3])?->key())->not->toBe(LinkTarget::from(['page' => 3])?->key())
        ->and(LinkTarget::strip(3, 'a')->key())->toBe(LinkTarget::from(['page' => '3', 'strip' => 'a'])?->key())
        ->not->toBe(LinkTarget::page(3)->key())
        ->not->toBe(LinkTarget::strip(3, 'b')->key())
        ->not->toBe(LinkTarget::strip(4, 'a')->key());
});

it('gives the domain of an address on the web, without www', function (array $value, ?string $host): void {
    expect(LinkTarget::from($value)?->host())->toBe($host);
})->with([
    'another site' => [['url' => 'https://www.NTTB.nl/competitie'], 'nttb.nl'],
    'a sub domain' => [['url' => 'https://uitslagen.dordrechtsport.nl'], 'uitslagen.dordrechtsport.nl'],
    'this site' => [['url' => 'https://ttvmerwestad.nl/teams'], 'ttvmerwestad.nl'],
    'a path' => [['url' => '/teams'], null],
    'an anchor' => [['url' => '#jeugd'], null],
    'a page' => [['page' => 3], null],
    'an email' => [['email' => 'info@ttvmerwestad.nl'], null],
]);

it('gives a strip on a page back as its page and strip', function (): void {
    $target = LinkTarget::strip(12, 'a');

    expect($target->kind)->toBe(LinkKind::Strip)
        ->and($target->pageId)->toBe(12)
        ->and($target->stripId)->toBe('a')
        ->and($target->fields())->toBe(['page' => 12, 'strip' => 'a'])
        ->and($target->href())->toBeNull();
});
