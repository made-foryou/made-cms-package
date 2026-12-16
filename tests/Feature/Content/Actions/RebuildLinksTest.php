<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\RebuildLinks;
use Made\CmsPackage\Content\Data\RebuiltLinks;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Support\MediaLink;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    useStripTypes();
});

it('makes the links of every page destinations and builds where they are, deleted pages too', function (): void {
    $target = Page::factory()->published()->at('/over-ons')->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Over ons', 'link' => ['page' => $target->id]]], id: 'a')])
        ->withDraft([storedStrip('hero', ['actie' => ['text' => 'Bond', 'link' => ['url' => 'https://www.nttb.nl']]], id: 'a')])
        ->create(['updated_at' => '2026-11-20 10:30:00']);
    $deleted = Page::factory()->withStrips([storedStrip('hero', ['actie' => ['text' => 'Over ons', 'link' => ['page' => $target->id]]], id: 'b')])->create();
    $deleted->delete();

    expect(RebuildLinks::run())->toEqual(new RebuiltLinks(pages: 3, converted: 2, places: 2));

    $about = Link::query()->where('page_id', $target->id)->sole();
    $stored = Page::query()->findOrFail($page->id);

    expect($stored->strips[0]['values']['actie']['link'])->toBe(['link' => $about->id])
        ->and($stored->draft_strips[0]['values']['actie']['link'])->toBe(['link' => Link::query()->where('url', 'https://www.nttb.nl')->sole()->id])
        ->and($stored->updated_at->format('Y-m-d H:i:s'))->toBe('2026-11-20 10:30:00')
        ->and(LinkUsage::query()->count())->toBe(3);
});

it('changes nothing the second time', function (): void {
    $target = Page::factory()->published()->at('/over-ons')->create();
    Page::factory()->published()->withStrips([storedStrip('hero', ['actie' => ['text' => 'Over ons', 'link' => ['page' => $target->id]]], id: 'a')])->create();
    RebuildLinks::run();
    $rows = LinkUsage::query()->orderBy('id')->get()->toArray();

    expect(RebuildLinks::run())->toEqual(new RebuiltLinks(pages: 2, converted: 0, places: 1))
        ->and(LinkUsage::query()->orderBy('id')->get()->toArray())->toBe($rows);
});

it('makes the links in a text destinations, and changes nothing the second time', function (): void {
    $target = Page::factory()->published()->at('/over-ons')->create();
    $page = Page::factory()->published()->withStrips([storedStrip('hero', [
        'tekst' => '<p>Jan &amp; <a href="/over-ons">wij</a> zijn \'thuis\' bij <a href="lid-worden">ons</a>.</p>',
    ], id: 'a')])->create();

    expect(RebuildLinks::run())->toEqual(new RebuiltLinks(pages: 2, converted: 1, places: 1));

    $stored = $page->refresh()->strips;
    $about = Link::query()->where('page_id', $target->id)->sole();

    expect($stored[0]['values']['tekst'])->toBe("<p>Jan &amp; <a data-cms-link=\"{$about->id}\">wij</a> zijn &#039;thuis&#039; bij <a href=\"lid-worden\">ons</a>.</p>")
        ->and(RebuildLinks::run())->toEqual(new RebuiltLinks(pages: 2, converted: 0, places: 1))
        ->and($page->refresh()->strips)->toBe($stored);
});

it('makes the pasted link of a document that document, so the library knows it is used', function (): void {
    $file = Media::factory()->document()->create(['name' => 'reglement']);
    $url = MediaLink::url($file->ulid, $file->name);
    $page = Page::factory()->published()->withStrips([storedStrip('hero', [
        'actie' => ['text' => 'Reglement', 'link' => ['url' => $url]],
        'tekst' => '<p>Lees <a href="'.$url.'">het reglement</a>.</p>',
    ], id: 'a')])->create();

    expect(RebuildLinks::run())->toEqual(new RebuiltLinks(pages: 1, converted: 1, places: 2));

    $link = Link::query()->where('media_id', $file->id)->sole();
    $places = MediaUsage::query()->orderBy('field')->pluck('media_id', 'field')->all();

    expect($page->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $link->id])
        ->and($places)->toBe(['actie.link' => $file->id, "tekst.{$link->id}.1" => $file->id])
        ->and(RebuildLinks::run())->toEqual(new RebuiltLinks(pages: 1, converted: 0, places: 2))
        ->and(MediaUsage::query()->count())->toBe(2);
});

it('fixes the anchors of the strips of every page, and changes nothing the second time', function (): void {
    $page = Page::factory()->published()->withStrips([storedStrip('hero', id: 'a'), storedStrip('hero', id: 'b')])->create(['updated_at' => '2026-11-20 10:30:00']);
    Page::factory()->create();

    expect(RebuildLinks::run())->toEqual(new RebuiltLinks(pages: 2, converted: 1, places: 0));

    $stored = Page::query()->findOrFail($page->id);

    expect($stored->strip_anchors)->toBe(['a' => 'hero', 'b' => 'hero-2'])
        ->and($stored->updated_at->format('Y-m-d H:i:s'))->toBe('2026-11-20 10:30:00')
        ->and(RebuildLinks::run())->toEqual(new RebuiltLinks(pages: 2, converted: 0, places: 0));
});
