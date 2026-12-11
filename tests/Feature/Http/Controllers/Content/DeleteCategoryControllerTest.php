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
    $this->sponsors = Category::factory()->named('Sponsors')->atPosition(2)->create();
    Page::factory()->count(2)->article(newsOverview())->inCategory($this->club)->create();
});

it('takes a category away with its articles to another and says so above the list, once', function (): void {
    $this->delete('made-cms/news/categories/'.$this->club->id, ['to' => (string) $this->youth->id])
        ->assertRedirect('/made-cms/news/categories');

    expect(Category::query()->inOrder()->pluck('name')->all())->toBe(['Jeugd', 'Sponsors'])
        ->and(Page::query()->inCategory($this->youth->id)->count())->toBe(2);

    $this->get('made-cms/news/categories')->assertSee('Clubnieuws is weggehaald. De 2 berichten staan nu in Jeugd.');
    $this->get('made-cms/news/categories')->assertDontSee('Clubnieuws is weggehaald.');
});

it('takes a category away and leaves its articles without one', function (): void {
    $this->delete('made-cms/news/categories/'.$this->club->id, ['to' => 'none'])
        ->assertRedirect('/made-cms/news/categories');

    expect(Page::query()->articles('nieuws')->withoutCategory()->count())->toBe(2);

    $this->get('made-cms/news/categories')->assertSee('Clubnieuws is weggehaald. De 2 berichten hebben nu geen categorie.');
});

it('takes a category without articles away without a choice', function (): void {
    $this->delete('made-cms/news/categories/'.$this->sponsors->id)->assertRedirect('/made-cms/news/categories');

    expect(Category::query()->find($this->sponsors->id))->toBeNull();

    $this->get('made-cms/news/categories')->assertSee('Sponsors is weggehaald.');
});

it('asks where the articles go when nothing is chosen, at the list of the card', function (): void {
    $from = '/made-cms/news/categories?delete='.$this->club->id;

    $this->from($from)
        ->delete('made-cms/news/categories/'.$this->club->id, ['to' => ''])
        ->assertRedirect($from.'#made-cms-categorie-'.$this->club->id)
        ->assertSessionHasErrorsIn('category-'.$this->club->id, ['to' => 'Kies eerst waar de berichten heen gaan.']);

    expect(Category::query()->count())->toBe(3);

    $card = str((string) $this->get($from)->getContent())->after('id="made-cms-categorie-'.$this->club->id.'"')->before('</li>')->value();

    expect($card)->toContain('Kies eerst waar de berichten heen gaan.')->toContain('aria-invalid="true"');
});

it('refuses a destination that is gone or the category itself', function (bool $gone): void {
    $this->from('/made-cms/news/categories?delete='.$this->club->id)
        ->delete('made-cms/news/categories/'.$this->club->id, ['to' => (string) ($gone ? missingId() : $this->club->id)])
        ->assertSessionHasErrorsIn('category-'.$this->club->id, ['to' => 'Die categorie is er niet meer. Kies een andere.']);

    expect(Category::query()->count())->toBe(3);
})->with([
    'gone' => [true],
    'itself' => [false],
]);

it('answers 404 for a category that is gone', function (): void {
    $this->delete('made-cms/news/categories/'.missingId(), ['to' => 'none'])->assertNotFound();
});

it('refuses an editor without the news screen and sends a guest to the login', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->delete('made-cms/news/categories/'.$this->sponsors->id)
        ->assertForbidden();

    auth('made-cms')->logout();
    $this->delete('made-cms/news/categories/'.$this->sponsors->id)->assertRedirect(route('made-cms-package.login'));

    expect(Category::query()->count())->toBe(3);
});
