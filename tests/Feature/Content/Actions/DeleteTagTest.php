<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\DeleteTag;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

it('takes a tag off every page and away', function (): void {
    $actie = Tag::factory()->named('Actie')->create();
    $nakijken = Tag::factory()->named('Nakijken')->create();
    $page = Page::factory()->withTags($actie, $nakijken)->create();
    Page::factory()->withTags($actie)->create();
    Page::factory()->withTags($actie)->deletedAt(now())->create();

    $deleted = DeleteTag::run($actie->id);

    expect($deleted?->name)->toBe('Actie')
        ->and($deleted?->pages)->toBe(2)
        ->and(Tag::query()->pluck('id')->all())->toBe([$nakijken->id])
        ->and(PageTag::query()->ofTag($actie)->count())->toBe(0)
        ->and(PageTag::query()->ofPage($page)->pluck('tag_id')->all())->toBe([$nakijken->id]);
});

it('does nothing for a tag that is gone already', function (): void {
    expect(DeleteTag::run(missingId()))->toBeNull();
});
