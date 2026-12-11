<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DeleteCategory;
use Made\CmsPackage\Content\Data\CategoryDestination;
use Made\CmsPackage\Content\Exceptions\CategoryDestinationMissing;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

it('takes away a category without articles, and the others close up', function (): void {
    $club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $match = Category::factory()->named('Competitie')->atPosition(2)->create();

    $deleted = DeleteCategory::run($youth->id, null);

    expect($deleted->name)->toBe('Jeugd')
        ->and($deleted->articles)->toBe(0)
        ->and($deleted->destination)->toBeNull()
        ->and(Category::query()->ofCollection('nieuws')->inOrder()->pluck('position', 'id')->all())->toBe([$club->id => 0, $match->id => 1]);
});

it('refuses to take away a category with articles before the editor chose where they go', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $article = Page::factory()->article(Page::factory()->create())->inCategory($youth)->create();

    expect(fn () => DeleteCategory::run($youth->id, null))->toThrow(CategoryDestinationMissing::class)
        ->and(Category::query()->whereKey($youth->id)->exists())->toBeTrue()
        ->and($article->refresh()->category_id)->toBe($youth->id);
});

it('moves the articles to the category the editor chose, the deleted ones too', function (): void {
    $overview = Page::factory()->create();
    $club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $live = Page::factory()->article($overview)->inCategory($youth)->published()->create();
    $draft = Page::factory()->article($overview)->inCategory($youth)->create();
    $trashed = Page::factory()->article($overview)->inCategory($youth)->deletedAt(now())->create();

    $deleted = DeleteCategory::run($youth->id, CategoryDestination::category($club->id));

    expect($deleted->articles)->toBe(2)
        ->and($deleted->destination?->id)->toBe($club->id)
        ->and($deleted->destination?->name)->toBe('Clubnieuws')
        ->and($live->refresh()->category_id)->toBe($club->id)
        ->and($draft->refresh()->category_id)->toBe($club->id)
        ->and(Page::withTrashed()->find($trashed->id)?->category_id)->toBe($club->id)
        ->and(Category::query()->whereKey($youth->id)->exists())->toBeFalse();
});

it('leaves the articles without a category when the editor chose none', function (): void {
    Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $article = Page::factory()->article(Page::factory()->create())->inCategory($youth)->create();

    $deleted = DeleteCategory::run($youth->id, CategoryDestination::none());

    expect($deleted->articles)->toBe(1)
        ->and($deleted->destination)->toBeNull()
        ->and($article->refresh()->category_id)->toBeNull();
});

it('takes away the last category with its articles', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $article = Page::factory()->article(Page::factory()->create())->inCategory($youth)->create();

    DeleteCategory::run($youth->id, CategoryDestination::none());

    expect(Category::query()->count())->toBe(0)
        ->and($article->refresh()->category_id)->toBeNull();
});

it('needs no choice for a category that only deleted articles have, which lose it', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $trashed = Page::factory()->article(Page::factory()->create())->inCategory($youth)->deletedAt(now())->create();

    expect(DeleteCategory::run($youth->id, null)->articles)->toBe(0)
        ->and(Page::withTrashed()->find($trashed->id)?->category_id)->toBeNull();
});

it('leaves who changed an article last and when', function (): void {
    $editor = Editor::factory()->create();
    $youth = Category::factory()->named('Jeugd')->create();
    $article = Page::factory()->article(Page::factory()->create())->inCategory($youth)->create(['updated_by' => $editor->id]);
    $changed = $article->refresh()->updated_at;
    $this->travel(2)->hours();

    DeleteCategory::run($youth->id, CategoryDestination::none());

    expect($article->refresh()->updated_at?->toIso8601String())->toBe($changed?->toIso8601String())
        ->and($article->updated_by)->toBe($editor->id);
});

it('refuses a destination that is not there, the category itself or one of another collection', function (string $which): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $agenda = Category::factory()->named('Agenda')->inCollection('agenda')->create();
    $article = Page::factory()->article(Page::factory()->create())->inCategory($youth)->create();
    $destination = match ($which) {
        'missing' => $agenda->id + 1,
        'itself' => $youth->id,
        default => $agenda->id,
    };

    expect(fn () => DeleteCategory::run($youth->id, CategoryDestination::category($destination)))->toThrow(CategoryNotFound::class)
        ->and($article->refresh()->category_id)->toBe($youth->id)
        ->and(Category::query()->count())->toBe(2);
})->with(['missing', 'itself', 'other collection']);

it('refuses a category that is not there', function (): void {
    expect(fn () => DeleteCategory::run(1, CategoryDestination::none()))->toThrow(CategoryNotFound::class);
});
