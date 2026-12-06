<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\MergeTags;
use Made\CmsPackage\Content\Exceptions\TagNotFound;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

it('gives the pages of one tag the other and takes the first away', function (): void {
    $actie = Tag::factory()->named('Actie')->create();
    $nakijken = Tag::factory()->named('Nakijken')->create();
    $both = Page::factory()->withTags($actie, $nakijken)->create();
    $one = Page::factory()->withTags($actie)->create();
    $other = Page::factory()->withTags($nakijken)->create();
    $deleted = Page::factory()->withTags($actie)->deletedAt(now())->create();

    $into = MergeTags::run($actie->id, $nakijken->id);

    expect($into->id)->toBe($nakijken->id)
        ->and($into->name)->toBe('Nakijken')
        ->and(Tag::query()->pluck('id')->all())->toBe([$nakijken->id])
        ->and(PageTag::query()->ofTag($nakijken)->orderBy('page_id')->pluck('page_id')->all())
        ->toBe([$both->id, $one->id, $other->id, $deleted->id]);
});

it('keeps a tag that is put together with itself', function (): void {
    $actie = Tag::factory()->named('Actie')->create();
    $page = Page::factory()->withTags($actie)->create();

    MergeTags::run($actie->id, $actie->id);

    expect(PageTag::query()->ofPage($page)->pluck('tag_id')->all())->toBe([$actie->id]);
});

it('refuses a tag that is not there', function (bool $from): void {
    $actie = Tag::factory()->named('Actie')->create();
    $page = Page::factory()->withTags($actie)->create();

    expect(fn () => $from ? MergeTags::run(missingId(), $actie->id) : MergeTags::run($actie->id, missingId()))
        ->toThrow(TagNotFound::class)
        ->and(PageTag::query()->ofPage($page)->pluck('tag_id')->all())->toBe([$actie->id]);
})->with(['the one that goes' => [true], 'the one that stays' => [false]]);
