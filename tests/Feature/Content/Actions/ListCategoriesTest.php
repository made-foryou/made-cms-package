<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ListCategories;
use Made\CmsPackage\Content\Data\CategorySummary;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

it('lists the categories of a collection in the order of the editor, with their articles that are not deleted', function (): void {
    $overview = Page::factory()->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    Category::factory()->named('Agenda')->inCollection('agenda')->create();
    Page::factory()->article($overview)->inCategory($youth)->published()->create();
    Page::factory()->article($overview)->inCategory($youth)->create();
    Page::factory()->article($overview)->inCategory($youth)->deletedAt(now())->create();
    Page::factory()->article($overview)->inCategory($club)->create();
    Page::factory()->article($overview)->create();
    Page::factory()->article($overview)->deletedAt(now())->create();
    Page::factory()->article($overview, 'agenda')->create();

    $categories = ListCategories::run('nieuws');

    expect(array_map(static fn (CategorySummary $category): array => [$category->id, $category->name, $category->slug, $category->articles], $categories->all))
        ->toBe([[$club->id, 'Clubnieuws', 'clubnieuws', 1], [$youth->id, 'Jeugd', 'jeugd', 2]])
        ->and($categories->withoutCategory)->toBe(1)
        ->and($categories->mostUsedId)->toBe($youth->id)
        ->and($categories->isEmpty())->toBeFalse();
});

it('takes the first in the order as the most used when categories have as many articles, or none', function (): void {
    $overview = Page::factory()->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();

    expect(ListCategories::run('nieuws')->mostUsedId)->toBe($club->id);

    Page::factory()->article($overview)->inCategory($youth)->create();
    Page::factory()->article($overview)->inCategory($club)->create();

    expect(ListCategories::run('nieuws')->mostUsedId)->toBe($club->id);
});

it('has no categories and no most used before an editor makes one', function (): void {
    Page::factory()->article(Page::factory()->create())->create();

    $categories = ListCategories::run('nieuws');

    expect($categories->all)->toBe([])
        ->and($categories->isEmpty())->toBeTrue()
        ->and($categories->mostUsedId)->toBeNull()
        ->and($categories->withoutCategory)->toBe(1);
});
