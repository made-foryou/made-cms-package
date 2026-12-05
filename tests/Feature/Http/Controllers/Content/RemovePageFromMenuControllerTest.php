<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

it('takes a page out of the menu and goes back to its block, which says so once', function (): void {
    $join = Page::factory()->inOtherMenu('footer', 0)->inOtherMenu('top-bar', 0)->create(['title' => 'Lid worden', 'slug' => 'lid-worden']);
    $contact = Page::factory()->inOtherMenu('footer', 1)->create(['title' => 'Contact', 'slug' => 'contact']);

    $this->delete('made-cms/pages/'.$join->id.'/menus/footer')
        ->assertRedirect('/made-cms/pages#made-cms-blok-footer');

    expect(MenuItem::query()->inMenu('footer')->inMenuOrder()->pluck('page_id')->all())->toBe([$contact->id])
        ->and(MenuItem::query()->inMenu('top-bar')->pluck('page_id')->all())->toBe([$join->id]);

    $this->get('made-cms/pages')->assertSee('Lid worden staat niet meer in Footermenu.');
});

it('leaves a page that is not in the menu as it is', function (): void {
    $page = Page::factory()->create(['title' => 'Lid worden']);

    $this->delete('made-cms/pages/'.$page->id.'/menus/footer')
        ->assertRedirect('/made-cms/pages#made-cms-blok-footer');

    expect(MenuItem::query()->count())->toBe(0);
});

it('answers 404 for a menu the site does not name and for a page that is gone', function (): void {
    $page = Page::factory()->inOtherMenu('footer')->create();

    $this->delete('made-cms/pages/'.$page->id.'/menus/zijbalk')->assertNotFound();
    $this->delete('made-cms/pages/'.$page->id.'/menus/main')->assertNotFound();
    $this->delete('made-cms/pages/'.missingId().'/menus/footer')->assertNotFound();

    expect(MenuItem::query()->count())->toBe(1);
});

it('refuses an editor without roles', function (): void {
    $page = Page::factory()->inOtherMenu('footer')->create();

    $this->actingAs(Editor::factory()->withRoles()->create(), 'made-cms')
        ->delete('made-cms/pages/'.$page->id.'/menus/footer')
        ->assertForbidden();

    expect(MenuItem::query()->count())->toBe(1);
});
