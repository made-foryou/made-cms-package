<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ListPageTags;
use Made\CmsPackage\Content\Data\TagSummary;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Tag;

/**
 * @param  list<TagSummary>  $tags
 * @return list<string>
 */
function summarised(array $tags): array
{
    return array_map(static fn (TagSummary $tag): string => $tag->name.':'.$tag->pages, $tags);
}

it('lists every tag with its count of pages, in the order of their names', function (): void {
    $zomer = Tag::factory()->named('zomer')->create();
    $actie = Tag::factory()->named('Actie')->create();
    $bouw = Tag::factory()->named('bouw')->create();
    Page::factory()->withTags($zomer, $actie)->create();
    Page::factory()->withTags($actie)->create();
    Page::factory()->withTags($bouw, $zomer)->create();

    expect(summarised(ListPageTags::run()->all()))->toBe(['Actie:2', 'bouw:1', 'zomer:2']);
});

it('lists the tags of each page in the order of their names', function (): void {
    $zomer = Tag::factory()->named('Zomer')->create();
    $actie = Tag::factory()->named('Actie')->create();
    $page = Page::factory()->withTags($zomer, $actie)->create();
    $other = Page::factory()->create();

    $tags = ListPageTags::run();

    expect(summarised($tags->of($page->id)))->toBe(['Actie:1', 'Zomer:1'])
        ->and($tags->namesOf($page->id))->toBe(['Actie', 'Zomer'])
        ->and($tags->of($other->id))->toBe([])
        ->and($tags->find($actie->id)?->name)->toBe('Actie')
        ->and($tags->find(missingId()))->toBeNull();
});

it('counts no deleted page and leaves out a tag without other pages', function (): void {
    $actie = Tag::factory()->named('Actie')->create();
    $archief = Tag::factory()->named('Archief')->create();
    Tag::factory()->named('Leeg')->create();
    Page::factory()->withTags($actie)->create();
    $deleted = Page::factory()->withTags($actie, $archief)->deletedAt(now())->create();

    $tags = ListPageTags::run();

    expect(summarised($tags->all()))->toBe(['Actie:1'])
        ->and($tags->of($deleted->id))->toBe([])
        ->and($tags->isEmpty())->toBeFalse();
});

it('says when there is no tag', function (): void {
    Tag::factory()->named('Leeg')->create();

    expect(ListPageTags::run()->isEmpty())->toBeTrue();
});
