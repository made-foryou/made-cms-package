<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

it('puts a page last in the menu and goes back to its block, which says so once', function (): void {
    $contact = Page::factory()->inOtherMenu('footer', 0)->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);
    $join = Page::factory()->at('/lid-worden')->create(['title' => 'Lid worden', 'slug' => 'lid-worden']);

    $this->post('made-cms/pages/menus/footer', ['page_id' => $join->id])
        ->assertRedirect('/made-cms/pages#made-cms-blok-footer');

    expect(MenuItem::query()->inMenu('footer')->inMenuOrder()->pluck('page_id')->all())->toBe([$contact->id, $join->id]);

    $this->get('made-cms/pages')->assertSee('Lid worden staat nu als laatste in Footermenu.');
    $this->get('made-cms/pages')->assertDontSee('Lid worden staat nu als laatste in Footermenu.');
});

it('refuses a page that is gone in the block of the menu, not in another', function (): void {
    $gone = Page::factory()->deletedAt(now())->create(['title' => 'Oud', 'slug' => 'oud']);
    Page::factory()->at('/')->create(['slug' => '']);

    $this->from('/made-cms/pages')
        ->post('made-cms/pages/menus/footer', ['page_id' => $gone->id])
        ->assertRedirect('/made-cms/pages#made-cms-blok-footer')
        ->assertSessionHasErrorsIn('menu-footer', ['page_id' => 'Die pagina is er niet meer. Kies een andere.']);

    expect(MenuItem::query()->count())->toBe(0);
});

it('asks for a page', function (mixed $pageId): void {
    $this->from('/made-cms/pages')
        ->post('made-cms/pages/menus/footer', ['page_id' => $pageId])
        ->assertRedirect('/made-cms/pages#made-cms-blok-footer')
        ->assertSessionHasErrorsIn('menu-footer', ['page_id' => 'Kies een pagina.']);
})->with(['none' => null, 'text' => 'contact']);

it('answers 404 for a menu the site does not name, the main menu too', function (string $menu): void {
    $page = Page::factory()->create();

    $this->post('made-cms/pages/menus/'.$menu, ['page_id' => $page->id])->assertNotFound();

    expect(MenuItem::query()->count())->toBe(0);
})->with(['unknown' => 'zijbalk', 'the main menu' => 'main']);

it('refuses an editor without roles and sends a guest to the login', function (): void {
    $page = Page::factory()->create();

    $this->actingAs(Editor::factory()->withRoles()->create(), 'made-cms')
        ->post('made-cms/pages/menus/footer', ['page_id' => $page->id])
        ->assertForbidden();

    auth('made-cms')->logout();
    $this->post('made-cms/pages/menus/footer', ['page_id' => $page->id])->assertRedirect(route('made-cms-package.login'));

    expect(MenuItem::query()->count())->toBe(0);
});
