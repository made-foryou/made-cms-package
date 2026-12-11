<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\MoveCategory;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Exceptions\InvalidCategoryPosition;
use Made\CmsPackage\Content\Models\Category;

/**
 * @return list<string>
 */
function categoryOrder(string $collection = 'nieuws'): array
{
    /** @var list<string> $names */
    $names = Category::query()->ofCollection($collection)->inOrder()->pluck('name')->all();

    return $names;
}

it('puts a category at another place, and the others close up', function (): void {
    Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    Category::factory()->named('Competitie')->atPosition(1)->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(2)->create();
    Category::factory()->named('Sponsors')->atPosition(3)->create();

    $moved = MoveCategory::run($youth->id, 1);

    expect(categoryOrder())->toBe(['Clubnieuws', 'Jeugd', 'Competitie', 'Sponsors'])
        ->and(Category::query()->ofCollection('nieuws')->inOrder()->pluck('position')->all())->toBe([0, 1, 2, 3])
        ->and($moved->id)->toBe($youth->id)
        ->and($moved->name)->toBe('Jeugd')
        ->and($moved->position)->toBe(1)
        ->and($moved->count)->toBe(4);
});

it('moves a category to the top and to the bottom', function (): void {
    $club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    Category::factory()->named('Competitie')->atPosition(1)->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(2)->create();

    MoveCategory::run($youth->id, 0);
    MoveCategory::run($club->id, 2);

    expect(categoryOrder())->toBe(['Jeugd', 'Competitie', 'Clubnieuws']);
});

it('closes the gaps of an order with places that are missing or doubled', function (): void {
    Category::factory()->named('Clubnieuws')->atPosition(4)->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(4)->create();
    Category::factory()->named('Competitie')->atPosition(9)->create();

    MoveCategory::run($youth->id, 2);

    expect(categoryOrder())->toBe(['Clubnieuws', 'Competitie', 'Jeugd'])
        ->and(Category::query()->ofCollection('nieuws')->inOrder()->pluck('position')->all())->toBe([0, 1, 2]);
});

it('leaves the categories of another collection alone', function (): void {
    Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    Category::factory()->named('Agenda')->inCollection('agenda')->atPosition(5)->create();

    expect(MoveCategory::run($youth->id, 0)->count)->toBe(2)
        ->and(Category::query()->ofCollection('agenda')->value('position'))->toBe(5);
});

it('refuses a place outside the list, and a category that is not there', function (int $position): void {
    Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();

    expect(fn () => MoveCategory::run($youth->id, $position))->toThrow(InvalidCategoryPosition::class)
        ->and(fn () => MoveCategory::run($youth->id + 1, 0))->toThrow(CategoryNotFound::class)
        ->and(categoryOrder())->toBe(['Clubnieuws', 'Jeugd']);
})->with(['before the first' => [-1], 'after the last' => [2]]);
