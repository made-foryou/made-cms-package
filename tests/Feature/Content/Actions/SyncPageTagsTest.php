<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\SyncPageTags;
use Made\CmsPackage\Content\Data\PageTagChoice;
use Made\CmsPackage\Content\Exceptions\InvalidTagName;
use Made\CmsPackage\Content\Exceptions\PageNotFound;
use Made\CmsPackage\Content\Exceptions\TagNameTooLong;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

/**
 * @return list<string>
 */
function tagsOf(Page $page): array
{
    return PageTag::query()->ofPage($page)->with('tag')->orderBy('tag_id')->get()->map(fn (PageTag $row): string => (string) $row->tag?->name)->all();
}

it('gives a page exactly the tags an editor ticked', function (): void {
    $actie = Tag::factory()->named('Actie')->create();
    $nakijken = Tag::factory()->named('Nakijken')->create();
    $archief = Tag::factory()->named('Archief')->create();
    $page = Page::factory()->withTags($actie, $archief)->create();

    $tagged = SyncPageTags::run($page, new PageTagChoice([$actie->id, $nakijken->id]));

    expect(tagsOf($page))->toBe(['Actie', 'Nakijken'])
        ->and($tagged->page->id)->toBe($page->id)
        ->and($tagged->tags)->toBe(['Actie', 'Nakijken'])
        ->and(Tag::query()->count())->toBe(3);
});

it('takes every tag off a page for an empty choice and keeps the tags themselves', function (): void {
    $page = Page::factory()->withTags('Actie')->create();

    $tagged = SyncPageTags::run($page->id, new PageTagChoice([]));

    expect(tagsOf($page))->toBe([])
        ->and($tagged->tags)->toBe([])
        ->and(Tag::query()->count())->toBe(1);
});

it('makes a new tag from a name and gives it to the page next to the ticked ones', function (): void {
    $actie = Tag::factory()->named('Actie')->create();
    $page = Page::factory()->create();

    $tagged = SyncPageTags::run($page, new PageTagChoice([$actie->id], newName: ' Zomer '));

    expect(tagsOf($page))->toBe(['Actie', 'Zomer'])
        ->and($tagged->tags)->toBe(['Actie', 'Zomer']);
});

it('ticks the tag that has the name already instead of making a second', function (): void {
    $actie = Tag::factory()->named('Actie')->create();
    $page = Page::factory()->create();

    SyncPageTags::run($page, new PageTagChoice([], newName: 'actie'));

    expect(tagsOf($page))->toBe(['Actie'])
        ->and(Tag::query()->pluck('id')->all())->toBe([$actie->id]);
});

it('hands back the tags of the page in the order of their names', function (): void {
    $page = Page::factory()->create();
    $zomer = Tag::factory()->named('zomer')->create();
    $actie = Tag::factory()->named('Actie')->create();
    $bouw = Tag::factory()->named('bouw')->create();

    $tagged = SyncPageTags::run($page, new PageTagChoice([$zomer->id, $actie->id, $bouw->id]));

    expect($tagged->tags)->toBe(['Actie', 'bouw', 'zomer']);
});

it('passes over an id of a tag that is not there', function (): void {
    $page = Page::factory()->create();

    SyncPageTags::run($page, new PageTagChoice([missingId()]));

    expect(tagsOf($page))->toBe([]);
});

it('leaves the time and the editor of the last change of the page as they are', function (): void {
    $page = Page::factory()->create(['updated_at' => now()->subDay(), 'updated_by' => null]);
    $before = $page->updated_at;

    SyncPageTags::run($page, new PageTagChoice([], newName: 'Actie'));

    expect($page->refresh()->updated_at->equalTo($before))->toBeTrue()
        ->and($page->updated_by)->toBeNull();
});

it('refuses a deleted page', function (): void {
    $page = Page::factory()->deletedAt(now())->create();

    expect(fn () => SyncPageTags::run($page->id, new PageTagChoice([], newName: 'Actie')))->toThrow(PageNotFound::class)
        ->and(Tag::query()->count())->toBe(0);
});

it('refuses a page that is not there', function (): void {
    expect(fn () => SyncPageTags::run(missingId(), new PageTagChoice([])))->toThrow(PageNotFound::class);
});

it('refuses a new name without letters or one that is too long, before it changes anything', function (string $name, string $refusal): void {
    $page = Page::factory()->withTags('Actie')->create();

    expect(fn () => SyncPageTags::run($page, new PageTagChoice([], newName: $name)))->toThrow($refusal)
        ->and(tagsOf($page))->toBe(['Actie']);
})->with([
    'empty' => ['  ', InvalidTagName::class],
    'too long' => [str_repeat('a', 41), TagNameTooLong::class],
]);

it('never tags an article of a collection', function (): void {
    $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->create();

    expect(fn () => SyncPageTags::run($article, new PageTagChoice([], 'Actie')))->toThrow(PageNotFound::class)
        ->and(PageTag::query()->count())->toBe(0);
});
