<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Category;

beforeEach(function (): void {
    useCollections();
    $this->actingAs(Editor::factory()->create(), 'made-cms');
    $this->club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    $this->youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $this->sponsors = Category::factory()->named('Sponsors')->atPosition(2)->create();
});

/**
 * The names of the categories in their order.
 *
 * @return list<string>
 */
function categoryNamesInOrder(): array
{
    return Category::query()->inOrder()->pluck('name')->all();
}

it('puts a category at another place and answers without content', function (): void {
    $this->putJson('made-cms/news/categories/'.$this->sponsors->id.'/position', ['position' => 0])->assertNoContent();

    expect(categoryNamesInOrder())->toBe(['Sponsors', 'Clubnieuws', 'Jeugd']);
});

it('refuses a place the list does not have, or none', function (array $body): void {
    $this->putJson('made-cms/news/categories/'.$this->youth->id.'/position', $body)
        ->assertUnprocessable()
        ->assertJsonPath('errors.position.0', 'Die plek is er niet meer: de lijst veranderde net. Probeer het nog eens.');

    expect(categoryNamesInOrder())->toBe(['Clubnieuws', 'Jeugd', 'Sponsors']);
})->with([
    'past the end' => [['position' => 3]],
    'below zero' => [['position' => -1]],
    'none' => [[]],
]);

it('answers 404 for a category that is gone', function (): void {
    $this->putJson('made-cms/news/categories/'.missingId().'/position', ['position' => 0])->assertNotFound();
});

it('refuses an editor without the news screen', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->putJson('made-cms/news/categories/'.$this->sponsors->id.'/position', ['position' => 0])
        ->assertForbidden();

    expect(categoryNamesInOrder())->toBe(['Clubnieuws', 'Jeugd', 'Sponsors']);
});
