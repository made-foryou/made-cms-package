<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useCollections();
    $this->actingAs(Editor::factory()->create(), 'made-cms');
    $this->club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    $this->youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $overview = newsOverview();
    $this->articles = Page::factory()->count(2)->article($overview)->inCategory($this->club)->create();
    Page::factory()->article($overview)->inCategory($this->youth)->create();
});

it('gives a category another name and goes back to its card, which says so once', function (): void {
    $this->put('made-cms/news/categories/'.$this->youth->id, ['name' => ' Junioren '])
        ->assertRedirect('/made-cms/news/categories#made-cms-categorie-'.$this->youth->id);

    expect($this->youth->refresh()->only('name', 'slug'))->toBe(['name' => 'Junioren', 'slug' => $this->youth->slug]);

    $this->get('made-cms/news/categories')->assertSee('Jeugd heet nu Junioren. Bezoekers zien dat meteen bij het bericht.');
    $this->get('made-cms/news/categories')->assertDontSee('Jeugd heet nu Junioren.');
});

it('asks first whether a category goes into the one that has the name, with the question in the address', function (): void {
    $this->put('made-cms/news/categories/'.$this->club->id, ['name' => 'jeugd'])
        ->assertRedirect('/made-cms/news/categories?merge='.$this->club->id.'&into='.$this->youth->id.'&name=jeugd#made-cms-categorie-'.$this->club->id);

    expect(Category::query()->count())->toBe(2)
        ->and($this->club->refresh()->name)->toBe('Clubnieuws');
});

it('puts the category together with the one that has the name once the editor confirms', function (): void {
    $this->put('made-cms/news/categories/'.$this->club->id, ['name' => 'jeugd', 'merge' => '1'])
        ->assertRedirect('/made-cms/news/categories#made-cms-categorie-'.$this->youth->id);

    expect(Category::query()->pluck('id')->all())->toBe([$this->youth->id])
        ->and(Page::query()->inCategory($this->youth->id)->count())->toBe(3);

    $this->get('made-cms/news/categories')->assertSee('Clubnieuws is samengevoegd met Jeugd. Daar staan nu 3 berichten.');
});

it('refuses a name that is empty or too long at the card, in an error bag of its own', function (string $name, string $error): void {
    $from = '/made-cms/news/categories?rename='.$this->youth->id;

    $this->from($from)
        ->put('made-cms/news/categories/'.$this->youth->id, ['name' => $name])
        ->assertRedirect($from.'#made-cms-categorie-'.$this->youth->id)
        ->assertSessionHasErrorsIn('category-'.$this->youth->id, ['name' => $error]);

    expect($this->youth->refresh()->name)->toBe('Jeugd');

    $card = str((string) $this->get($from)->getContent())->after('id="made-cms-categorie-'.$this->youth->id.'"')->before('</li>')->value();

    expect($card)->toContain($error)->toContain('aria-invalid="true"');
})->with([
    'empty' => ['  ', 'Geef de categorie een naam.'],
    'too long' => [str_repeat('a', 41), 'Houd de naam van een categorie op hooguit 40 tekens.'],
]);

it('answers 404 for a category that is gone', function (): void {
    $this->put('made-cms/news/categories/'.missingId(), ['name' => 'Junioren'])->assertNotFound();
});

it('refuses an editor without the news screen and sends a guest to the login', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->put('made-cms/news/categories/'.$this->youth->id, ['name' => 'Junioren'])
        ->assertForbidden();

    auth('made-cms')->logout();
    $this->put('made-cms/news/categories/'.$this->youth->id, ['name' => 'Junioren'])->assertRedirect(route('made-cms-package.login'));

    expect($this->youth->refresh()->name)->toBe('Jeugd');
});
