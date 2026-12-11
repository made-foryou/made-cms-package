<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ListSiteCategories;
use Made\CmsPackage\Content\Data\CategorySummary;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Tests\Fixtures\Collections\Valid\News;

beforeEach(function (): void {
    useCollections();
    $this->overview = newsOverview();
});

it('lists the categories of the collection in their order, each with the articles visitors see', function (): void {
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    Category::factory()->named('Sponsors')->atPosition(2)->create();
    Category::factory()->named('Blog')->inCollection('blog')->atPosition(0)->create();
    $article = fn () => Page::factory()->article($this->overview);
    $article()->published()->create(['category_id' => $youth->id]);
    $article()->published()->create(['category_id' => $youth->id]);
    $article()->published()->create(['category_id' => $club->id]);
    $article()->create(['category_id' => $club->id]);
    $article()->published()->hidden()->create(['category_id' => $club->id]);
    $article()->published()->deletedAt(now())->create(['category_id' => $youth->id]);

    $categories = ListSiteCategories::run(new News);

    expect(array_map(fn (CategorySummary $category): array => [$category->name, $category->slug, $category->articles], $categories))->toBe([
        ['Clubnieuws', 'clubnieuws', 1],
        ['Jeugd', 'jeugd', 2],
        ['Sponsors', 'sponsors', 0],
    ]);
});

it('lists nothing for a collection without categories', function (): void {
    expect(ListSiteCategories::run(new News))->toBe([]);
});
