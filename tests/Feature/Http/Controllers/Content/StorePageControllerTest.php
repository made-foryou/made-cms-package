<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

it('creates the page and shows that it is ready', function (): void {
    $response = $this->from('/made-cms/pages/new')->post('made-cms/pages', ['title' => 'Jeugd', 'slug' => '', 'parent_id' => '', 'in_menu' => '1']);

    $page = Page::query()->with('route')->sole();

    $response->assertRedirect('/made-cms/pages/'.$page->id)
        ->assertSessionHas('made-cms-package.page_created', $page->id);

    expect($page->title)->toBe('Jeugd')
        ->and($page->route?->path)->toBe('/jeugd')
        ->and($page->in_menu)->toBeTrue();
});

it('takes the slug, the parent and the menu flag the editor chose', function (): void {
    $about = Page::factory()->at('/over-ons')->create();

    $this->post('made-cms/pages', ['title' => 'Jeugd', 'slug' => 'Onze Jeugd', 'parent_id' => (string) $about->id, 'in_menu' => '0']);

    $page = Page::query()->with('route')->whereKeyNot($about->id)->sole();

    expect($page->route?->path)->toBe('/over-ons/onze-jeugd')
        ->and($page->parent_id)->toBe($about->id)
        ->and($page->in_menu)->toBeFalse();
});

it('creates a page of the type the editor chose, with the strips of that type', function (): void {
    usePageTypes();

    $this->post('made-cms/pages', ['title' => 'Teams', 'type' => 'team', 'in_menu' => '1']);

    $page = Page::query()->sole();

    expect($page->type)->toBe('team')
        ->and(array_column($page->draft_strips ?? [], 'type'))->toBe(['hero', 'cards']);
});

it('creates an ordinary page without a type', function (): void {
    usePageTypes();

    $this->post('made-cms/pages', ['title' => 'Jeugd', 'type' => '', 'in_menu' => '1']);

    expect(Page::query()->sole()->type)->toBeNull();
});

it('refuses a type the site does not define', function (mixed $type): void {
    usePageTypes();

    $this->from('/made-cms/pages/new')->post('made-cms/pages', ['title' => 'Teams', 'type' => $type])
        ->assertRedirect('/made-cms/pages/new')
        ->assertSessionHasErrors(['type' => 'Die soort pagina kent de site niet (meer). Kies een andere soort.']);

    expect(Page::query()->count())->toBe(0);
})->with(['unknown' => ['contact'], 'no text' => [['team']]]);

it('asks for a name', function (): void {
    $this->from('/made-cms/pages/new')->post('made-cms/pages', ['title' => ' '])
        ->assertRedirect('/made-cms/pages/new')
        ->assertSessionHasErrors(['title' => 'Geef de pagina een naam.']);

    expect(Page::query()->count())->toBe(0);
});

it('proposes the first free address when the address is taken, with what the editor typed', function (): void {
    Page::factory()->at('/jeugd')->create();

    $this->from('/made-cms/pages/new')->post('made-cms/pages', ['title' => 'Jeugd', 'slug' => '', 'in_menu' => '1'])
        ->assertSessionHasErrors(['slug' => 'Dat adres heeft al een andere pagina. We vulden een vrij adres in: maak de pagina zo aan, of pas het aan.'])
        ->assertSessionHasInput(['title' => 'Jeugd', 'slug' => 'jeugd-2', 'in_menu' => '1']);

    $this->get('/made-cms/pages/new')
        ->assertSee('value="Jeugd"', false)
        ->assertSee('value="jeugd-2"', false)
        ->assertSee('data-slug-veld data-open', false)
        ->assertSee('class="veld fout"', false)
        ->assertSee('We vulden een vrij adres in');

    expect(Page::query()->count())->toBe(1);
});

it('only says the address is taken when no free address fits under the parent', function (): void {
    $parentPath = '/'.str_repeat('a', 120).'/'.str_repeat('b', 120).'/'.str_repeat('c', 10);
    $parent = Page::factory()->at($parentPath)->create(['slug' => str_repeat('c', 10)]);
    Page::factory()->under($parent)->at($parentPath.'/d')->create(['slug' => 'd']);

    $this->from('/made-cms/pages/new')->post('made-cms/pages', ['title' => 'D', 'slug' => 'd', 'parent_id' => $parent->id, 'in_menu' => '1'])
        ->assertSessionHasErrors(['slug' => 'Dat adres heeft al een andere pagina.'])
        ->assertSessionHasInput(['slug' => 'd']);
});

it('refuses a slug that leaves nothing', function (): void {
    $this->from('/made-cms/pages/new')->post('made-cms/pages', ['title' => 'Jeugd', 'slug' => '???'])
        ->assertSessionHasErrors(['slug' => 'Een adres bestaat uit kleine letters, cijfers en streepjes, zoals over-ons.']);
});

it('refuses an address that gets longer than 120 characters once it is made', function (array $typed): void {
    $this->from('/made-cms/pages/new')->post('made-cms/pages', [...$typed, 'in_menu' => '1'])
        ->assertSessionHasErrors(['slug' => 'Houd het adres op hooguit 120 tekens. Een letter als ß of щ telt daarin als meer tekens.']);

    expect(Page::query()->count())->toBe(0);
})->with([
    'from the name' => [['title' => str_repeat('щ', 120), 'slug' => '']],
    'typed' => [['title' => 'Jeugd', 'slug' => str_repeat('щ', 50)]],
]);

it('refuses an address longer than 255 characters', function (): void {
    $parent = Page::factory()->at('/'.str_repeat('a', 120).'/'.str_repeat('b', 120))->create(['slug' => str_repeat('b', 120)]);

    $this->from('/made-cms/pages/new')->post('made-cms/pages', ['title' => str_repeat('c', 13), 'parent_id' => (string) $parent->id, 'in_menu' => '1'])
        ->assertSessionHasErrors(['slug' => 'Het hele adres wordt dan langer dan 255 tekens, bij deze pagina of een pagina eronder. Kies een korter adres.']);

    expect(Page::query()->count())->toBe(1);
});

it('refuses a parent that does not exist', function (): void {
    $this->from('/made-cms/pages/new')->post('made-cms/pages', ['title' => 'Jeugd', 'parent_id' => (string) missingId()])
        ->assertSessionHasErrors('parent_id');
});

it('sends a guest to the login page', function (): void {
    auth('made-cms')->logout();

    $this->post('made-cms/pages', ['title' => 'Jeugd'])->assertRedirect(route('made-cms-package.login'));

    expect(Page::query()->count())->toBe(0);
});

it('notes the editor who creates the page', function (): void {
    $editor = Editor::factory()->create();
    $this->actingAs($editor, 'made-cms');
    $this->post('made-cms/pages', ['title' => 'Jeugd', 'slug' => '', 'parent_id' => '', 'in_menu' => '1']);

    expect(Page::query()->sole()->updated_by)->toBe($editor->id);
});

it('puts the new page last in each other menu the editor switched on', function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();

    $this->post('made-cms/pages', ['title' => 'Jeugd', 'in_menu' => '0', 'menus' => ['footer' => '1', 'top-bar' => '0']]);
    $page = Page::query()->where('title', 'Jeugd')->sole();

    expect(MenuItem::query()->inMenu('footer')->inMenuOrder()->pluck('page_id')->all())->toBe([$contact->id, $page->id])
        ->and(MenuItem::query()->inMenu('top-bar')->count())->toBe(0)
        ->and($page->in_menu)->toBeFalse();
});

it('refuses the overview type of a collection when another page lists its articles', function (): void {
    useCollections();
    newsOverview();

    $this->from('/made-cms/pages/new')->post('made-cms/pages', ['title' => 'Blog', 'type' => 'nieuwsoverzicht'])
        ->assertRedirect('/made-cms/pages/new')
        ->assertSessionHasErrors(['type' => 'Een andere pagina heeft die soort al. De berichten staan onder één pagina.']);

    expect(Page::query()->count())->toBe(1);
});
