<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\AnchorStrips;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
});

it('gives a strip the key of its type as its anchor', function (): void {
    $page = Page::factory()->withStrips([storedStrip('hero', id: 'a'), storedStrip('cards', id: 'b')])->create();

    expect(AnchorStrips::run($page)->toArray())->toBe(['a' => 'hero', 'b' => 'cards']);
});

it('numbers the anchors of strips of the same type on a page', function (): void {
    $page = Page::factory()->withStrips([storedStrip('cards', id: 'a'), storedStrip('hero', id: 'b'), storedStrip('cards', id: 'c'), storedStrip('cards', id: 'd')])->create();

    expect(AnchorStrips::run($page)->toArray())->toBe(['a' => 'cards', 'b' => 'hero', 'c' => 'cards-2', 'd' => 'cards-3']);
});

it('gives the strips of the published version theirs first, and a strip of the draft the same one', function (): void {
    $page = Page::factory()->published()
        ->withStrips([storedStrip('cards', id: 'a')])
        ->withDraft([storedStrip('cards', id: 'n'), storedStrip('cards', id: 'a')])
        ->create();

    expect(AnchorStrips::run($page)->toArray())->toBe(['a' => 'cards', 'n' => 'cards-2']);
});

it('keeps an anchor once it is fixed, also when the strip moves or a strip of its type comes before it', function (): void {
    $page = Page::factory()->withStrips([storedStrip('cards', id: 'a'), storedStrip('cards', id: 'b')])->create();
    $page->strip_anchors = ['a' => 'cards', 'b' => 'cards-2'];
    $page->strips = [storedStrip('cards', id: 'n'), storedStrip('cards', id: 'b'), storedStrip('cards', id: 'a')];

    expect(AnchorStrips::run($page)->toArray())->toBe(['n' => 'cards-3', 'b' => 'cards-2', 'a' => 'cards']);
});

it('frees the anchor of a strip that left both versions', function (): void {
    $page = Page::factory()->withStrips([storedStrip('cards', id: 'n')])->create();
    $page->strip_anchors = ['a' => 'cards', 'n' => 'cards-2'];

    expect(AnchorStrips::run($page)->toArray())->toBe(['n' => 'cards-2']);
});

it('gives a strip that took a fixed anchor of another strip a new one', function (): void {
    $page = Page::factory()->withStrips([storedStrip('cards', id: 'a'), storedStrip('cards', id: 'b')])->create();
    $page->strip_anchors = ['a' => 'cards', 'b' => 'cards'];

    expect(AnchorStrips::run($page)->toArray())->toBe(['a' => 'cards', 'b' => 'cards-2']);
});

it('passes over an anchor that is no key, and names a strip whose type is no key after the strip', function (): void {
    $page = Page::factory()->withStrips([storedStrip('cards', id: 'a'), ['id' => 'b', 'type' => 'Oude strook', 'visible' => true, 'values' => []]])->create();
    $page->strip_anchors = ['a' => 'Over ons'];

    expect(AnchorStrips::run($page)->toArray())->toBe(['a' => 'cards', 'b' => 'strook']);
});

it('finds a strip by its anchor', function (): void {
    $page = Page::factory()->withStrips([storedStrip('hero', id: 'a'), storedStrip('cards', id: 'b')])->create();
    $anchors = AnchorStrips::run($page);

    expect($anchors->of('b'))->toBe('cards')
        ->and($anchors->of('x'))->toBeNull()
        ->and($anchors->stripAt('hero'))->toBe('a')
        ->and($anchors->stripAt('teams'))->toBeNull();
});
