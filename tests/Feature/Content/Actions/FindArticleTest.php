<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\FindArticle;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Tests\Fixtures\Collections\Valid\News;

beforeEach(function (): void {
    useCollections();
    $this->overview = newsOverview();
});

it('finds an article of the collection with its address', function (): void {
    $article = Page::factory()->article($this->overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);

    $found = FindArticle::run(new News, $article->id);

    expect($found?->is($article))->toBeTrue()
        ->and($found?->relationLoaded('route'))->toBeTrue()
        ->and($found?->route?->path)->toBe('/nieuws/open-dag');
});

it('finds no page of the tree, no article of another collection and no deleted article', function (): void {
    $other = Page::factory()->article($this->overview)->at('/nieuws/blog')->create(['slug' => 'blog', 'collection' => 'blog']);
    $deleted = Page::factory()->article($this->overview)->at('/nieuws/weg')->create(['slug' => 'weg']);
    $deleted->delete();

    expect(FindArticle::run(new News, $this->overview->id))->toBeNull()
        ->and(FindArticle::run(new News, $other->id))->toBeNull()
        ->and(FindArticle::run(new News, $deleted->id))->toBeNull()
        ->and(FindArticle::run(new News, missingId()))->toBeNull();
});
