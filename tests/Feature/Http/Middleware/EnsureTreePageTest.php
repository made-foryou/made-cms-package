<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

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
