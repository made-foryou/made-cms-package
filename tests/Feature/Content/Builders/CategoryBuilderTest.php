<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\CategoryName;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

it('reads the categories of one collection in the order of the editor, the first made first for the same place', function (): void {
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    $match = Category::factory()->named('Competitie')->atPosition(1)->create();
    Category::factory()->named('Agenda')->inCollection('agenda')->atPosition(0)->create();

    expect(Category::query()->ofCollection('nieuws')->inOrder()->pluck('id')->all())->toBe([$club->id, $youth->id, $match->id]);
});

it('finds a category by its name in any capitals, and by its slug', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();

    expect(Category::query()->named(CategoryName::fromString('JEUGD'))->value('id'))->toBe($youth->id)
        ->and(Category::query()->withSlug('jeugd')->value('id'))->toBe($youth->id)
        ->and(Category::query()->withSlug('junioren')->exists())->toBeFalse();
});

it('counts the articles of a category that are not deleted', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $overview = Page::factory()->create();
    Page::factory()->article($overview)->inCategory($youth)->count(2)->create();
    Page::factory()->article($overview)->inCategory($youth)->deletedAt(now())->create();

    expect(Category::query()->withArticleCounts()->whereKey($youth->id)->value('articles_count'))->toBe(2);
});

it('counts the articles of a category that visitors see', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $overview = Page::factory()->create();
    Page::factory()->article($overview)->inCategory($youth)->published()->count(2)->create();
    Page::factory()->article($overview)->inCategory($youth)->create();
    Page::factory()->article($overview)->inCategory($youth)->published()->hidden()->create();
    Page::factory()->article($overview)->inCategory($youth)->published()->deletedAt(now())->create();

    expect(Category::query()->withArticlesOnSite()->whereKey($youth->id)->value('articles_count'))->toBe(2);
});

it('finds the id of a category by its slug in one collection', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    Category::factory()->named('Agenda')->inCollection('agenda')->create();

    expect(Category::query()->ofCollection('nieuws')->idWithSlug('jeugd'))->toBe($youth->id)
        ->and(Category::query()->ofCollection('nieuws')->idWithSlug('agenda'))->toBeNull();
});

it('reads the slugs and the highest place of a collection', function (): void {
    expect(Category::query()->ofCollection('nieuws')->highestPosition())->toBeNull();

    Category::factory()->named('Jeugd')->atPosition(4)->create();
    Category::factory()->named('Competitie')->atPosition(2)->create();
    Category::factory()->named('Agenda')->inCollection('agenda')->atPosition(9)->create();

    expect(Category::query()->ofCollection('nieuws')->highestPosition())->toBe(4)
        ->and(Category::query()->ofCollection('nieuws')->slugs())->toBe(['competitie', 'jeugd']);
});
