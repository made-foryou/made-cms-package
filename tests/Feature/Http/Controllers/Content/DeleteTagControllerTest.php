<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Tag;

beforeEach(function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms');
    $this->actie = Tag::factory()->named('Actie')->create();
    Page::factory()->withTags($this->actie)->count(2)->create();
});

it('takes a tag off every page and away, and says so once', function (): void {
    $this->delete('made-cms/pages/tags/'.$this->actie->id)
        ->assertRedirect('/made-cms/pages/tags');

    expect(Tag::query()->count())->toBe(0);

    $this->get('made-cms/pages/tags')->assertSee('Actie is van 2 pagina’s gehaald.');
    $this->get('made-cms/pages/tags')->assertDontSee('Actie is van 2 pagina’s gehaald.');
});

it('answers 404 for a tag that is gone', function (): void {
    $this->delete('made-cms/pages/tags/'.missingId())->assertNotFound();
});

it('refuses an editor without roles and sends a guest to the login', function (): void {
    $this->actingAs(Editor::factory()->withRoles()->create(), 'made-cms')
        ->delete('made-cms/pages/tags/'.$this->actie->id)
        ->assertForbidden();

    auth('made-cms')->logout();
    $this->delete('made-cms/pages/tags/'.$this->actie->id)->assertRedirect(route('made-cms-package.login'));

    expect(Tag::query()->count())->toBe(1);
});
