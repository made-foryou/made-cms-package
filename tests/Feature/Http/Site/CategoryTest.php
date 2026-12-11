<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\Models\Category as CategoryModel;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Site\Category;

it('gives the categories in their order, with the address that filters on each and the articles visitors see', function (): void {
    useCollections();
    $overview = newsOverview();
    $youth = CategoryModel::factory()->named('Jeugd')->atPosition(1)->create();
    CategoryModel::factory()->named('Clubnieuws')->atPosition(0)->create();
    Page::factory()->count(2)->article($overview)->published()->create(['category_id' => $youth->id]);
    servePages(fn (Page $page) => response()->json(Category::all()));

    expect($this->get('/nieuws')->json())->toBe([
        ['key' => 'clubnieuws', 'name' => 'Clubnieuws', 'href' => '/nieuws?categorie=clubnieuws', 'current' => false, 'articles' => 0],
        ['key' => 'jeugd', 'name' => 'Jeugd', 'href' => '/nieuws?categorie=jeugd', 'current' => false, 'articles' => 2],
    ]);
});

it('marks the category the address filters on', function (): void {
    useCollections();
    newsOverview();
    CategoryModel::factory()->named('Clubnieuws')->atPosition(0)->create();
    CategoryModel::factory()->named('Jeugd')->atPosition(1)->create();
    servePages(fn (Page $page) => response()->json(array_map(fn (Category $category): bool => $category->current, Category::all())));

    expect($this->get('/nieuws?categorie=jeugd')->json())->toBe([false, true])
        ->and($this->get('/nieuws?categorie=weg')->json())->toBe([false, false]);
});

it('leads to the overview page from any page, and nowhere while visitors cannot open it', function (): void {
    useCollections();
    $overview = newsOverview('/actueel');
    CategoryModel::factory()->named('Jeugd')->create();
    Page::factory()->published()->at('/')->create();
    servePages(fn (Page $page) => response()->json(Category::all()));

    expect($this->get('/')->json('0.href'))->toBe('/actueel?categorie=jeugd');

    $overview->update(['status' => 'draft']);

    expect(Category::all()[0]->href)->toBeNull();
});

it('turns into the same json as its array', function (): void {
    useCollections();
    newsOverview();
    CategoryModel::factory()->named('Jeugd')->create();
    $category = Category::all()[0];

    expect(json_decode((string) json_encode($category), true))->toBe($category->toArray());
});

it('gives nothing without categories', function (): void {
    useCollections();
    newsOverview();

    expect(Category::all())->toBe([]);
});

it('tells the developer when the site has no collection', function (): void {
    Category::all();
})->throws(UnknownCollection::class);
