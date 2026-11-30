<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\FindLinks;
use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Models\Link;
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

it('reads the destinations of a page in the same number of queries however many links it has', function (): void {
    $pages = Page::factory()->count(10)->published()->create();
    $one = [['link' => storedLink(['page' => $pages[0]->id])->id], ['page' => $pages[1]->id]];
    $all = [...$pages->map(static fn (Page $page): array => ['link' => storedLink(['page' => $page->id])->id])->all(), ...$pages->map(static fn (Page $page): array => ['page' => $page->id])->all()];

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
