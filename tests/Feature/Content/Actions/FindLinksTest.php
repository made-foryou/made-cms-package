<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\FindLinks;
use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
});

function storedLink(array $value): Link
{
    return ResolveLink::run(LinkTarget::from($value) ?? throw new LogicException('No destination.')) ?? throw new LogicException('No link.');
}

it('gives the address of every destination a visitor can open, with its default', function (): void {
    $page = Page::factory()->published()->at('/lid-worden')->create();
    $draft = Page::factory()->at('/concept')->create();
    $gone = Page::factory()->published()->at('/oud')->create();
    $links = [
        'page' => storedLink(['page' => $page->id]),
        'draft' => storedLink(['page' => $draft->id]),
        'gone' => storedLink(['page' => $gone->id]),
        'address' => storedLink(['url' => 'https://www.nttb.nl']),
        'email' => storedLink(['email' => 'info@ttvmerwestad.nl', 'subject' => 'Lid worden']),
        'phone' => storedLink(['tel' => '078 613 00 00']),
    ];
    $gone->forceDelete();

    $found = FindLinks::run([...array_map(static fn (Link $link): array => ['link' => $link->id], array_values($links)), ['link' => missingId()]]);

    expect(array_map(static fn (Link $link): ?string => $found->href($link->id), $links))->toBe([
        'page' => '/lid-worden',
        'draft' => null,
        'gone' => null,
        'address' => 'https://www.nttb.nl',
        'email' => 'mailto:info@ttvmerwestad.nl?subject=Lid%20worden',
        'phone' => 'tel:0786130000',
    ])
        ->and($found->defaults($links['address']->id))->toEqual(new LinkOptions(true, []))
        ->and($found->defaults($links['page']->id))->toEqual(new LinkOptions(false, []))
        ->and($found->defaults(missingId()))->toBeNull();
});

it('gives the path of a page a link stored before it had a destination goes to, while a visitor can open it', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();
    $draft = Page::factory()->at('/concept')->create();

    $found = FindLinks::run([['page' => $page->id], ['page' => (string) $draft->id], ['url' => '/teams']]);

    expect($found->pagePath($page->id))->toBe('/over-ons')
        ->and($found->pagePath($draft->id))->toBeNull();
});

it('gives the path of a page with the anchor of a strip a visitor sees there, and null for any other', function (): void {
    useStripTypes();
    $page = Page::factory()->published()->at('/lid-worden')
        ->withStrips([storedStrip('cards', id: 'a'), storedStrip('cards', id: 'b'), storedStrip('cards', id: 'h', visible: false), storedStrip('oud', id: 'o')])
        ->withDraft([storedStrip('cards', id: 'n'), storedStrip('cards', id: 'a'), storedStrip('cards', id: 'b')])
        ->create();
    $home = Page::factory()->published()->at('/')->withStrips([storedStrip('hero', id: 'a')])->create();
    $draft = Page::factory()->at('/concept')->withStrips([storedStrip('cards', id: 'a')])->create();
    $links = [
        'a' => storedLink(['page' => $page->id, 'strip' => 'a']),
        'b' => storedLink(['page' => $page->id, 'strip' => 'b']),
        'hidden' => storedLink(['page' => $page->id, 'strip' => 'h']),
        'unknown type' => storedLink(['page' => $page->id, 'strip' => 'o']),
        'only in the draft' => storedLink(['page' => $page->id, 'strip' => 'n']),
        'home' => storedLink(['page' => $home->id, 'strip' => 'a']),
        'on a draft' => storedLink(['page' => $draft->id, 'strip' => 'a']),
    ];

    $found = FindLinks::run(array_map(static fn (Link $link): array => ['link' => $link->id], array_values($links)));

    expect(array_map(static fn (Link $link): ?string => $found->href($link->id), $links))->toBe([
        'a' => '/lid-worden#cards',
        'b' => '/lid-worden#cards-2',
        'hidden' => null,
        'unknown type' => null,
        'only in the draft' => null,
        'home' => '/#hero',
        'on a draft' => null,
    ])
        ->and($found->input($links['b']->id))->toBe(['page' => $page->id, 'strip' => 'b'])
        ->and($found->defaults($links['b']->id))->toEqual(new LinkOptions(false, []));
});

it('gives the path with the anchor of a strip a link stored before it had a destination goes to', function (): void {
    useStripTypes();
    $page = Page::factory()->published()->at('/lid-worden')->withStrips([storedStrip('cards', id: 'a'), storedStrip('cards', id: 'h', visible: false)])->create();

    $found = FindLinks::run([['page' => $page->id, 'strip' => 'a'], ['page' => $page->id, 'strip' => 'h'], ['page' => $page->id]]);

    expect($found->stripPath($page->id, 'a'))->toBe('/lid-worden#cards')
        ->and($found->stripPath($page->id, 'h'))->toBeNull()
        ->and($found->stripPath($page->id, 'x'))->toBeNull()
        ->and($found->pagePath($page->id))->toBe('/lid-worden');
});

it('gives the lasting link of a file, which needs no media disk', function (): void {
    config(['made-cms-package.media.disk' => 'missing']);
    $file = Media::factory()->document()->create(['name' => 'reglement']);
    $gone = Media::factory()->document()->create();
    $links = ['file' => storedLink(['file' => $file->id]), 'gone' => storedLink(['file' => $gone->id])];
    $gone->delete();

    $found = FindLinks::run([['link' => $links['file']->id], ['link' => $links['gone']->id]]);

    expect($found->href($links['file']->id))->toBe('https://ttvmerwestad.nl/made-cms/file/'.$file->ulid.'/reglement')
        ->and($found->defaults($links['file']->id))->toEqual(new LinkOptions(true, []))
        ->and($found->input($links['file']->id))->toBe(['file' => $file->id])
        ->and($found->href($links['gone']->id))->toBeNull()
        ->and($found->input($links['gone']->id))->toBeNull();
});

it('gives the lasting link of a file a link stored before it had a destination goes to, only of a document', function (): void {
    $file = Media::factory()->document()->create(['name' => 'reglement']);
    $photo = Media::factory()->create();

    $found = FindLinks::run([['file' => $file->id], ['file' => (string) $photo->id], ['file' => missingId()]]);

    expect($found->fileUrl($file->id))->toBe('https://ttvmerwestad.nl/made-cms/file/'.$file->ulid.'/reglement')
        ->and($found->fileUrl($photo->id))->toBeNull()
        ->and($found->fileUrl(missingId()))->toBeNull();
});

it('reads the destinations of a page in the same number of queries however many links it has', function (): void {
    $files = Media::factory()->count(10)->document()->create();
    useStripTypes();
    $pages = Page::factory()->count(10)->published()->withStrips([storedStrip('cards', id: 'a')])->create();
    $one = [['link' => storedLink(['page' => $pages[0]->id])->id], ['page' => $pages[1]->id], ['link' => storedLink(['file' => $files[0]->id])->id], ['file' => $files[1]->id], ['link' => storedLink(['page' => $pages[0]->id, 'strip' => 'a'])->id], ['page' => $pages[1]->id, 'strip' => 'a']];
    $all = [...$files->map(static fn (Media $file): array => ['link' => storedLink(['file' => $file->id])->id])->all(), ...$files->map(static fn (Media $file): array => ['file' => $file->id])->all(), ...$pages->map(static fn (Page $page): array => ['link' => storedLink(['page' => $page->id])->id])->all(), ...$pages->map(static fn (Page $page): array => ['page' => $page->id])->all(), ...$pages->map(static fn (Page $page): array => ['link' => storedLink(['page' => $page->id, 'strip' => 'a'])->id])->all(), ...$pages->map(static fn (Page $page): array => ['page' => $page->id, 'strip' => 'a'])->all()];

    DB::enableQueryLog();
    FindLinks::run($one);
    $few = count(DB::getQueryLog());
    DB::flushQueryLog();
    FindLinks::run($all);

    expect(count(DB::getQueryLog()))->toBe($few)
        ->and(FindLinks::run([])->href(1))->toBeNull();
});

it('asks nothing without links', function (): void {
    DB::enableQueryLog();
    FindLinks::run([['url' => '/teams'], ['tel' => '0786130000']]);

    expect(DB::getQueryLog())->toBe([]);
});
