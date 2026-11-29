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

it('opens an address on another site in a new tab, and everything else in the same one', function (array $value, bool $newTab): void {
    expect(LinkTarget::from($value)?->defaults())->toEqual(new LinkOptions($newTab, []));
})->with([
    'another site' => [['url' => 'https://www.nttb.nl'], true],
    'this site' => [['url' => 'https://ttvmerwestad.nl/teams'], false],
    'a path on this site' => [['url' => '/teams'], false],
    'a page' => [['page' => 3], false],
    'an email' => [['email' => 'info@ttvmerwestad.nl'], false],
    'a phone number' => [['tel' => '0786130000'], false],
]);

it('keys a destination by what it is, so the same one is found again', function (): void {
    $key = LinkTarget::from(['url' => 'mailto:info@ttvmerwestad.nl?subject=Lid%20worden'])?->key();

    expect($key)->toHaveLength(64)
        ->toBe(LinkTarget::from(['email' => 'INFO@ttvmerwestad.nl', 'subject' => 'Lid worden'])?->key())
        ->not->toBe(LinkTarget::from(['email' => 'info@ttvmerwestad.nl'])?->key())
        ->and(LinkTarget::from(['page' => 3])?->key())->not->toBe(LinkTarget::from(['url' => '/3'])?->key());
});
