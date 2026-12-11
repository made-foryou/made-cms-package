<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\CreateCategory;
use Made\CmsPackage\Content\Data\CategoryName;
use Made\CmsPackage\Content\Data\NewCategory;
use Made\CmsPackage\Content\Exceptions\CategoryNameTaken;
use Made\CmsPackage\Content\Exceptions\CategoryNameTooLong;
use Made\CmsPackage\Content\Exceptions\InvalidCategoryName;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

it('makes the first category at the top, and leaves the articles that are there without one', function (): void {
    $overview = Page::factory()->create();
    $article = Page::factory()->article($overview)->create();

    $category = CreateCategory::run(new NewCategory('nieuws', '  Eerste   elftal '));

    expect($category->name)->toBe('Eerste elftal')
        ->and($category->collection)->toBe('nieuws')
        ->and($category->name_key)->toBe(CategoryName::fromString('eerste elftal')->key())
        ->and($category->slug)->toBe('eerste-elftal')
        ->and($category->position)->toBe(0)
        ->and($article->refresh()->category_id)->toBeNull();
});

it('puts a new category at the bottom of the list', function (): void {
    Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    Category::factory()->named('Jeugd')->atPosition(3)->create();
    Category::factory()->named('Agenda')->inCollection('agenda')->atPosition(7)->create();

    expect(CreateCategory::run(new NewCategory('nieuws', 'Competitie'))->position)->toBe(4);
});

it('refuses a name another category of the collection has, in any capitals, and says which one', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();

    try {
        CreateCategory::run(new NewCategory('nieuws', 'JEUGD'));
        $this->fail('The name of another category was taken.');
    } catch (CategoryNameTaken $taken) {
        expect($taken->categoryId)->toBe($youth->id)
            ->and($taken->name)->toBe('Jeugd');
    }

    expect(Category::query()->count())->toBe(1);
});

it('lets another collection have a category of the same name', function (): void {
    Category::factory()->named('Jeugd')->inCollection('agenda')->create();

    expect(CreateCategory::run(new NewCategory('nieuws', 'Jeugd'))->slug)->toBe('jeugd');
});

it('gives a new category the next free slug when its own is taken', function (): void {
    Category::factory()->named('Junioren')->withSlug('jeugd')->create();
    Category::factory()->named('Pupillen')->withSlug('jeugd-2')->create();

    expect(CreateCategory::run(new NewCategory('nieuws', 'Jeugd'))->slug)->toBe('jeugd-3');
});

it('refuses a name with nothing in it, or one that is too long', function (string $name, string $exception): void {
    expect(fn () => CreateCategory::run(new NewCategory('nieuws', $name)))->toThrow($exception)
        ->and(Category::query()->count())->toBe(0);
})->with([
    'empty' => ['   ', InvalidCategoryName::class],
    'too long' => [str_repeat('a', CategoryName::MAX_LENGTH + 1), CategoryNameTooLong::class],
]);
