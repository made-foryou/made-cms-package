<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    useCollections();
});

it('opens the edit shell of an article for an editor who opens the news screen', function (): void {
    $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->create(['title' => 'Open dag']);

    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms')
        ->get('made-cms/pages/'.$article->id.'/edit')
        ->assertOk()
        ->assertSee('Open dag');
});

it('forbids the edit shell of an article to an editor who opens the pages but not the news', function (): void {
    $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->withDraft([storedStrip('hero', id: 'a')])->create();
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');

    $this->get('made-cms/pages/'.$article->id.'/edit')->assertForbidden();
    $this->getJson('made-cms/pages/'.$article->id.'/strips')->assertForbidden();
    $this->getJson('made-cms/pages/'.$article->id.'/strips/a')->assertForbidden();
    $this->getJson('made-cms/pages/'.$article->id.'/draft')->assertForbidden();
    $this->postJson('made-cms/pages/'.$article->id.'/publish')->assertForbidden();

    expect($article->refresh()->status)->toBe(PageStatus::Draft);
});

it('keeps opening the edit shell of a page of the tree for an editor who opens the pages', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons']);

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->get('made-cms/pages/'.$page->id.'/edit')
        ->assertOk();
});

it('sends a guest to the login page, and answers a guest asking for json with unauthorized', function (): void {
    $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->create();

    $this->get('made-cms/pages/'.$article->id.'/edit')->assertRedirect(route('made-cms-package.login'));
    $this->getJson('made-cms/pages/'.$article->id.'/draft')->assertUnauthorized();
});

it('publishes an article through the bar of the edit shell', function (): void {
    $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->create();

    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms')
        ->postJson('made-cms/pages/'.$article->id.'/publish')
        ->assertNoContent();

    expect($article->refresh()->status)->toBe(PageStatus::Published);
});
