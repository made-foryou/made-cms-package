<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\LocateStrip;
use Made\CmsPackage\Content\Enums\StripPresence;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
});

it('says a visitor sees a published, visible strip of a type in the catalogue, whatever the draft does with it', function (): void {
    $page = Page::factory()->published()
        ->withStrips([storedStrip('cards', id: 'a')])
        ->withDraft([storedStrip('cards', id: 'b')])
        ->create();

    expect(LocateStrip::run($page, 'a'))->toBe(StripPresence::Shown);
});

it('says a strip only the draft shows comes once the page is published', function (): void {
    $page = Page::factory()->published()
        ->withStrips([storedStrip('cards', id: 'a', visible: false)])
        ->withDraft([storedStrip('cards', id: 'a'), storedStrip('hero', id: 'n')])
        ->create();

    expect(LocateStrip::run($page, 'a'))->toBe(StripPresence::Draft)
        ->and(LocateStrip::run($page, 'n'))->toBe(StripPresence::Draft);
});

it('says a strip the working copy hides is hidden', function (): void {
    $page = Page::factory()->published()->withStrips([storedStrip('cards', id: 'a', visible: false)])->create();
    $draft = Page::factory()->published()
        ->withStrips([storedStrip('cards', id: 'a')])
        ->withDraft([storedStrip('cards', id: 'a', visible: false)])
        ->create();

    expect(LocateStrip::run($page, 'a'))->toBe(StripPresence::Hidden)
        ->and(LocateStrip::run($draft, 'a'))->toBe(StripPresence::Shown);
});

it('says a strip that left the page, or whose type left the catalogue, is gone', function (): void {
    $page = Page::factory()->published()
        ->withStrips([storedStrip('cards', id: 'a', visible: false), storedStrip('oud', id: 'b')])
        ->withDraft([storedStrip('oud', id: 'b')])
        ->create();

    expect(LocateStrip::run($page, 'a'))->toBe(StripPresence::Gone)
        ->and(LocateStrip::run($page, 'b'))->toBe(StripPresence::Gone)
        ->and(LocateStrip::run($page, 'x'))->toBe(StripPresence::Gone);
});
