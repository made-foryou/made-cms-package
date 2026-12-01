<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ResolveLinks;
use Made\CmsPackage\Content\Data\LinkReplacement;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    useStripTypes();
});

it('makes every link of both versions of a page a destination, with how it opens there only where that differs', function (): void {
    $target = Page::factory()->published()->at('/over-ons')->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Bond', 'link' => ['url' => 'https://www.nttb.nl', 'new_tab' => true]]], id: 'a')])
        ->withDraft([storedStrip('hero', ['knoppen' => [['id' => 'k1', 'tekst' => 'Over ons', 'gaat_naar' => ['page' => $target->id, 'new_tab' => true, 'rel' => []]]]], id: 'a')])
        ->create();

    ResolveLinks::run($page);

    $bond = Link::query()->where('url', 'https://www.nttb.nl')->sole();
    $about = Link::query()->where('page_id', $target->id)->sole();

    expect($page->strips[0]['values']['actie'])->toBe(['text' => 'Bond', 'link' => ['link' => $bond->id]])
        ->and($page->draft_strips[0]['values']['knoppen'][0]['gaat_naar'])->toBe(['link' => $about->id, 'new_tab' => true])
        ->and($page->isDirty(['strips', 'draft_strips']))->toBeTrue();
});

it('leaves a destination, a link it cannot make one, and a strip whose type left the catalogue as they are', function (): void {
    $link = Link::factory()->create();
    $strips = [
        storedStrip('hero', ['knoppen' => [['id' => 'k1', 'tekst' => 'Een', 'gaat_naar' => ['link' => $link->id]], ['id' => 'k2', 'tekst' => 'Weg', 'gaat_naar' => ['page' => missingId()]]]], id: 'a'),
        storedStrip('oud', ['knop' => ['url' => '/oud']], id: 'b'),
    ];
    $page = Page::factory()->published()->withStrips($strips)->create();

    ResolveLinks::run($page);

    expect($page->isDirty())->toBeFalse()
        ->and(Link::query()->count())->toBe(1);
});

it('replaces a destination by another in both versions, in a button and in the items of a list', function (): void {
    $gone = Page::factory()->published()->at('/locatie')->create();
    $home = Page::factory()->published()->at('/')->create();
    $from = Link::factory()->toPage($gone)->create()->refresh();
    $to = Link::factory()->toPage($home)->create()->refresh();
    $other = Link::factory()->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Route', 'link' => ['link' => $from->id]], 'knoppen' => [['id' => 'k1', 'tekst' => 'Bond', 'gaat_naar' => ['link' => $other->id]]]], id: 'a')])
        ->withDraft([storedStrip('hero', ['knoppen' => [['id' => 'k1', 'tekst' => 'Route', 'gaat_naar' => ['link' => $from->id]], ['id' => 'k2', 'tekst' => 'Bond', 'gaat_naar' => ['link' => $other->id]]]], id: 'a')])
        ->create();

    ResolveLinks::run($page, new LinkReplacement($from, $to));

    expect($page->strips[0]['values']['actie'])->toBe(['text' => 'Route', 'link' => ['link' => $to->id]])
        ->and($page->strips[0]['values']['knoppen'][0]['gaat_naar'])->toBe(['link' => $other->id])
        ->and($page->draft_strips[0]['values']['knoppen'][0]['gaat_naar'])->toBe(['link' => $to->id])
        ->and($page->draft_strips[0]['values']['knoppen'][1]['gaat_naar'])->toBe(['link' => $other->id]);
});

it('keeps how a link opens at its place, as a difference from the destination that replaces it only where it differs', function (): void {
    $from = Link::factory()->create(['new_tab' => true])->refresh();
    $to = Link::factory()->toPage(Page::factory()->published()->at('/')->create())->create()->refresh();
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['knoppen' => [
        ['id' => 'k1', 'tekst' => 'Zoals de bestemming', 'gaat_naar' => ['link' => $from->id]],
        ['id' => 'k2', 'tekst' => 'Eigen keuze', 'gaat_naar' => ['link' => $from->id, 'new_tab' => false, 'rel' => ['nofollow']]],
    ]], id: 'a')])->create();

    ResolveLinks::run($page, new LinkReplacement($from, $to));

    expect($page->strips[0]['values']['knoppen'][0]['gaat_naar'])->toBe(['link' => $to->id, 'new_tab' => true])
        ->and($page->strips[0]['values']['knoppen'][1]['gaat_naar'])->toBe(['link' => $to->id, 'rel' => ['nofollow']]);
});

it('leaves a strip whose type left the catalogue as it is when it replaces a destination', function (): void {
    $from = Link::factory()->create()->refresh();
    $to = Link::factory()->create()->refresh();
    $page = Page::factory()->published()->withStrips([storedStrip('oud', ['knop' => ['link' => $from->id]], id: 'b')])->create();

    ResolveLinks::run($page, new LinkReplacement($from, $to));

    expect($page->isDirty())->toBeFalse();
});
