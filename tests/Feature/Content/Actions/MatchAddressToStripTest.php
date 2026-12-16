<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\MatchAddressToStrip;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.example']);
    useStripTypes();
});

function matchedToStrip(string $url, ?Page $linkedFrom = null): LinkTarget
{
    return MatchAddressToStrip::run(LinkTarget::from(['url' => $url]) ?? throw new LogicException('No destination.'), $linkedFrom);
}

it('makes an address with the anchor of a strip that strip, typed as a path or in full', function (): void {
    $page = Page::factory()->published()->at('/lid-worden')->withStrips([storedStrip('hero', id: 'a'), storedStrip('cards', id: 'b')])->create();

    foreach (['/lid-worden#cards', 'https://www.ttvmerwestad.example/lid-worden#cards', '/lid-worden/#cards'] as $url) {
        expect(matchedToStrip($url))->toEqual(LinkTarget::strip($page->id, 'b'));
    }
});

it('finds a strip on the home page and one the draft holds, by the anchor it has kept', function (): void {
    $home = Page::factory()->published()->at('/')->withStrips([storedStrip('hero', id: 'a')])->withDraft([storedStrip('cards', id: 'n'), storedStrip('hero', id: 'a')])->create();
    $home->forceFill(['strip_anchors' => ['a' => 'welkom']])->save();

    expect(matchedToStrip('/#welkom'))->toEqual(LinkTarget::strip($home->id, 'a'))
        ->and(matchedToStrip('/#cards'))->toEqual(LinkTarget::strip($home->id, 'n'))
        ->and(matchedToStrip('/#hero')->kind)->toBe(LinkKind::Address);
});

it('makes a bare anchor a strip on the page the link is on, also one it is about to store', function (): void {
    $page = Page::factory()->at('/over-ons')->withStrips([storedStrip('cards', id: 'b')])->create();
    $page->draft_strips = [storedStrip('cards', id: 'b'), storedStrip('hero', id: 'n')];

    expect(matchedToStrip('#cards', $page))->toEqual(LinkTarget::strip($page->id, 'b'))
        ->and(matchedToStrip('#hero', $page))->toEqual(LinkTarget::strip($page->id, 'n'))
        ->and(matchedToStrip('/over-ons#hero', $page))->toEqual(LinkTarget::strip($page->id, 'n'))
        ->and(matchedToStrip('#cards')->url)->toBe('#cards')
        ->and(matchedToStrip('#cards', Page::factory()->withStrips([storedStrip('cards', id: 'b')])->make())->url)->toBe('#cards');
});

it('leaves every other address as it is', function (string $url): void {
    Page::factory()->published()->at('/lid-worden')->withStrips([storedStrip('cards', id: 'b')])->create();

    expect(matchedToStrip($url)->url)->toBe($url);
})->with([
    'an anchor no strip has' => ['/lid-worden#aanmelden'],
    'a page without the anchor' => ['/lid-worden'],
    'a path that is no page' => ['/teams#cards'],
    'an address with a query' => ['/lid-worden?jaar=2026#cards'],
    'the same address on another site' => ['https://andere-club.example/lid-worden#cards'],
    'an empty anchor' => ['/lid-worden#'],
]);

it('leaves a target that is no address as it is', function (): void {
    $page = Page::factory()->create();

    expect(MatchAddressToStrip::run(LinkTarget::page($page->id), $page))->toEqual(LinkTarget::page($page->id));
});
