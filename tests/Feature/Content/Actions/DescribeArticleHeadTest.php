<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DescribeArticleHead;
use Made\CmsPackage\Content\Data\CategoryDescription;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

it('gives nothing for a page of the tree', function (): void {
    expect(DescribeArticleHead::run(Page::factory()->published()->create()))->toBeNull();
});

it('gives the day an article appeared, its last publication, the author a visitor sees and its category', function (): void {
    $writer = Editor::factory()->create();
    $category = Category::factory()->create(['name' => 'Jeugd', 'slug' => 'jeugd']);
    $article = Page::factory()->article(newsOverview())->published()->datedAt(CarbonImmutable::parse('2026-10-15 10:12'))
        ->byAuthor($writer)->inCategory($category)->create(['published_at' => CarbonImmutable::parse('2026-10-20 08:30')]);

    $head = DescribeArticleHead::run($article);

    expect($head?->datedAt?->toIso8601String())->toBe(CarbonImmutable::parse('2026-10-15 10:12')->toIso8601String())
        ->and($head?->publishedAt?->toIso8601String())->toBe(CarbonImmutable::parse('2026-10-20 08:30')->toIso8601String())
        ->and($head?->authorId)->toBe($writer->id)
        ->and($head?->category)->toEqual(new CategoryDescription($category->id, 'Jeugd', 'jeugd'));
});

it('leaves out an author the editor hid and a category that is gone', function (): void {
    $article = Page::factory()->article(newsOverview())->byAuthor(Editor::factory()->create(), shown: false)
        ->create(['category_id' => null]);

    $head = DescribeArticleHead::run($article);

    expect($head?->authorId)->toBeNull()
        ->and($head?->category)->toBeNull()
        ->and($head?->datedAt)->toBeNull();
});
