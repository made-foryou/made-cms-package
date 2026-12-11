<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\RenameCategory;
use Made\CmsPackage\Content\Data\CategoryName;
use Made\CmsPackage\Content\Exceptions\CategoryNameTaken;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Exceptions\InvalidCategoryName;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

it('gives a category another name, and keeps its slug and its articles', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $article = Page::factory()->article(Page::factory()->create())->inCategory($youth)->create();

    $renamed = RenameCategory::run($youth->id, ' Junioren ');

    expect($renamed->from)->toBe('Jeugd')
        ->and($renamed->category->id)->toBe($youth->id)
        ->and($renamed->category->name)->toBe('Junioren')
        ->and($renamed->merged)->toBeFalse()
        ->and($youth->refresh()->slug)->toBe('jeugd')
        ->and($youth->name_key)->toBe(CategoryName::fromString('junioren')->key())
        ->and($article->refresh()->category_id)->toBe($youth->id);
});

it('changes only the capitals of a category', function (): void {
    $youth = Category::factory()->named('jeugd')->create();

    $renamed = RenameCategory::run($youth->id, 'Jeugd');

    expect($renamed->category->name)->toBe('Jeugd')
        ->and($renamed->merged)->toBeFalse()
        ->and(Category::query()->count())->toBe(1);
});

it('refuses the name of another category of the collection, in any capitals, and says which one', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $match = Category::factory()->named('Competitie')->create();

    try {
        RenameCategory::run($youth->id, 'COMPETITIE');
        $this->fail('The name of another category was taken.');
    } catch (CategoryNameTaken $taken) {
        expect($taken->categoryId)->toBe($match->id)
            ->and($taken->name)->toBe('Competitie');
    }

    expect($youth->refresh()->name)->toBe('Jeugd');
});

it('takes a name a category of another collection has', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    Category::factory()->named('Junioren')->inCollection('agenda')->create();

    expect(RenameCategory::run($youth->id, 'Junioren')->category->name)->toBe('Junioren');
});

it('puts a category together with the one that has the name when the editor confirms it', function (): void {
    $overview = Page::factory()->create();
    $club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $match = Category::factory()->named('Competitie')->atPosition(2)->create();
    $article = Page::factory()->article($overview)->inCategory($youth)->create();
    $deleted = Page::factory()->article($overview)->inCategory($youth)->deletedAt(now())->create();

    $renamed = RenameCategory::run($youth->id, 'clubnieuws', merge: true);

    expect($renamed->from)->toBe('Jeugd')
        ->and($renamed->category->id)->toBe($club->id)
        ->and($renamed->category->name)->toBe('Clubnieuws')
        ->and($renamed->merged)->toBeTrue()
        ->and($renamed->articles)->toBe(1)
        ->and(Category::query()->whereKey($youth->id)->exists())->toBeFalse()
        ->and($article->refresh()->category_id)->toBe($club->id)
        ->and(Page::withTrashed()->find($deleted->id)?->category_id)->toBe($club->id)
        ->and(Category::query()->ofCollection('nieuws')->inOrder()->pluck('position', 'id')->all())->toBe([$club->id => 0, $match->id => 1]);
});

it('refuses a category that is not there, and a name with nothing in it', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();

    expect(fn () => RenameCategory::run($youth->id + 1, 'Junioren'))->toThrow(CategoryNotFound::class)
        ->and(fn () => RenameCategory::run($youth->id, '  '))->toThrow(InvalidCategoryName::class);
});
