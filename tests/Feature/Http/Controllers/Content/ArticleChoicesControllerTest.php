<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'https://example.test']);
});

it('is at the address of the page in the edit shell', function (): void {
    expect(route('made-cms-package.pages.links.articles', ['page' => 7], false))->toBe('/made-cms/pages/7/links/articles');
});

it('lists the articles newest first, with their title as an editor reads it, address, word and day', function (): void {
    Carbon::setTestNow('2026-12-14 12:00:00');
    useCollections();
    $overview = newsOverview();
    $old = Page::factory()->article($overview)->published()->at('/nieuws/oud')->datedAt(now()->subYear())->create(['title' => 'Oud']);
    $open = Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->datedAt(now()->subDay())->create(['title' => 'De *open* dag']);
    $draft = Page::factory()->article($overview)->at('/nieuws/concept')->create(['title' => 'Concept']);

    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')->getJson('made-cms/pages/'.$overview->id.'/links/articles');

    expect($response->assertOk()->json('articles'))->toBe([
        ['id' => $open->id, 'title' => 'De open dag', 'path' => '/nieuws/open-dag', 'state' => 'live', 'state_text' => 'Live', 'date' => 'gisteren'],
        ['id' => $old->id, 'title' => 'Oud', 'path' => '/nieuws/oud', 'state' => 'live', 'state_text' => 'Live', 'date' => '14 dec 2025'],
        ['id' => $draft->id, 'title' => 'Concept', 'path' => '/nieuws/concept', 'state' => 'draft', 'state_text' => 'Concept', 'date' => null],
    ])
        ->and($response->headers->getCacheControlDirective('no-store'))->toBeTrue();
});

it('finds an article by its title or its address', function (): void {
    useCollections();
    $overview = newsOverview();
    Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create(['title' => 'De *open* dag']);
    Page::factory()->article($overview)->published()->at('/nieuws/kampioen')->create(['title' => 'Kampioen']);

    $found = $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->getJson('made-cms/pages/'.$overview->id.'/links/articles?q=OPEN')
        ->json('articles');

    expect(array_column($found, 'title'))->toBe(['De open dag']);
});

it('offers the articles to whoever edits a page, also without the news', function (): void {
    useCollections();
    $overview = newsOverview();
    Page::factory()->article($overview)->published()->create(['title' => 'Kampioen']);
    $page = Page::factory()->create();

    $found = $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->getJson('made-cms/pages/'.$page->id.'/links/articles')
        ->assertOk()
        ->json('articles');

    expect(array_column($found, 'title'))->toBe(['Kampioen']);
});

it('answers 404 on a site without a collection', function (): void {
    useStripTypes();

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->getJson('made-cms/pages/'.Page::factory()->create()->id.'/links/articles')
        ->assertNotFound();
});

it('answers 403 to whoever does not edit the page and 401 to a guest', function (): void {
    useCollections();
    $article = Page::factory()->article(newsOverview())->create();

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->getJson('made-cms/pages/'.$article->id.'/links/articles')
        ->assertForbidden();
    auth('made-cms')->logout();
    $this->getJson('made-cms/pages/'.$article->id.'/links/articles')->assertUnauthorized();
});
