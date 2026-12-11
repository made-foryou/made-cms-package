<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Category;

beforeEach(function (): void {
    useCollections();
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

it('makes the first category of the news and goes back to its card, which says so once', function (): void {
    $response = $this->post('made-cms/news/categories', ['name' => '  Clubnieuws ']);
    $category = Category::query()->sole();

    $response->assertRedirect('/made-cms/news/categories#made-cms-categorie-'.$category->id);

    expect($category->only('collection', 'name', 'slug', 'position'))
        ->toBe(['collection' => 'nieuws', 'name' => 'Clubnieuws', 'slug' => 'clubnieuws', 'position' => 0]);

    $this->get('made-cms/news/categories')->assertSee('Clubnieuws is toegevoegd.');
    $this->get('made-cms/news/categories')->assertDontSee('Clubnieuws is toegevoegd.');
});

it('puts a next category at the bottom of the list', function (): void {
    Category::factory()->named('Clubnieuws')->atPosition(0)->create();

    $this->post('made-cms/news/categories', ['name' => 'Jeugd']);

    expect(Category::query()->inOrder()->pluck('name')->all())->toBe(['Clubnieuws', 'Jeugd']);

    $this->get('made-cms/news/categories')->assertSee('Jeugd is toegevoegd, onderaan de lijst.');
});

it('refuses a name another category has in any capitals, at the field of a new category', function (): void {
    Category::factory()->named('Jeugd')->create();

    $this->from('/made-cms/news/categories')
        ->post('made-cms/news/categories', ['name' => 'jeugd'])
        ->assertRedirect('/made-cms/news/categories#made-cms-categorie-nieuw')
        ->assertSessionHasErrorsIn('category-new', ['name' => 'Jeugd bestaat al. Hoofdletters tellen niet mee.']);

    expect(Category::query()->count())->toBe(1);

    $html = (string) $this->get('made-cms/news/categories')->getContent();
    $field = str($html)->after('id="made-cms-categorie-nieuw"')->value();

    expect($field)->toContain('Jeugd bestaat al. Hoofdletters tellen niet mee.')
        ->toContain('value="jeugd"')
        ->toContain('aria-invalid="true"');
});

it('refuses a name that is empty or too long', function (string $name, string $error): void {
    $this->from('/made-cms/news/categories')
        ->post('made-cms/news/categories', ['name' => $name])
        ->assertRedirect('/made-cms/news/categories#made-cms-categorie-nieuw')
        ->assertSessionHasErrorsIn('category-new', ['name' => $error]);

    expect(Category::query()->count())->toBe(0);
})->with([
    'empty' => ['  ', 'Geef de categorie een naam.'],
    'too long' => [str_repeat('a', 41), 'Houd de naam van een categorie op hooguit 40 tekens.'],
]);

it('answers 404 for a site without news', function (): void {
    useCollectionsWith();

    $this->post('made-cms/news/categories', ['name' => 'Jeugd'])->assertNotFound();

    expect(Category::query()->count())->toBe(0);
});

it('refuses an editor without the news screen and sends a guest to the login', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->post('made-cms/news/categories', ['name' => 'Jeugd'])
        ->assertForbidden();

    auth('made-cms')->logout();
    $this->post('made-cms/news/categories', ['name' => 'Jeugd'])->assertRedirect(route('made-cms-package.login'));

    expect(Category::query()->count())->toBe(0);
});
