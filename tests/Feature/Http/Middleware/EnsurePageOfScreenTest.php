<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Middleware\EnsurePageOfScreen;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

it('opens no screen of the pages for an article of a collection', function (string $method, string $uri): void {
    $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);

    $this->json($method, 'made-cms/pages/'.$article->id.$uri, ['title' => 'Ander', 'slug' => 'ander', 'parent_id' => '', 'in_menu' => '1'])
        ->assertNotFound();

    expect($article->refresh())->title->toBe('Open dag')->trashed()->toBeFalse();
})->with([
    'the page' => ['GET', ''],
    'its basics' => ['PUT', ''],
    'its meta' => ['PUT', '/meta'],
    'its visibility' => ['PUT', '/visibility'],
    'its place' => ['PUT', '/position'],
    'its tags' => ['PUT', '/tags'],
    'deleting' => ['DELETE', ''],
    'duplicating' => ['POST', '/duplicate'],
    'publishing now' => ['POST', '/publish-now'],
]);

it('keeps opening the screen of a page of the tree and of the overview page', function (): void {
    $overview = newsOverview();

    $this->get('made-cms/pages/'.$overview->id)->assertOk();
});

it('opens a route of the news only for an article', function (): void {
    Route::middleware(['web', EnsurePageOfScreen::using(Screen::News)])->get('test-news/{page}', fn (Page $page): string => (string) $page->title);
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);
    $page = Page::factory()->at('/over-ons')->create();

    $this->get('test-news/'.$article->id)->assertOk()->assertSee('Open dag');
    $this->get('test-news/'.$page->id)->assertNotFound();
    $this->get('test-news/'.$overview->id)->assertNotFound();
});
