<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\SyncMediaUsage;
use Made\CmsPackage\Content\Attention\ArticlePhotoSource;
use Made\CmsPackage\Content\Data\AttentionContext;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

/**
 * An article with this photo, with the places of its files stored.
 */
function articleWithPhoto(?Media $photo): Page
{
    $factory = Page::factory()->article(newsOverview());
    $article = ($photo === null ? $factory : $factory->withPhoto($photo))->create();
    SyncMediaUsage::run($article);

    return $article;
}

it('asks for a photo of an article without one', function (): void {
    expect((new ArticlePhotoSource)->items(articleWithPhoto(null), new AttentionContext))->toEqual([
        new AttentionItem(AttentionReason::ArticlePhotoMissing, AttentionSeverity::Medium),
    ]);
});

it('asks for the alt text of the photo of an article', function (): void {
    $photo = Media::factory()->create(['alt' => null]);

    expect((new ArticlePhotoSource)->items(articleWithPhoto($photo), new AttentionContext))->toEqual([
        new AttentionItem(AttentionReason::ArticlePhotoWithoutAlt, AttentionSeverity::Medium, ['media' => $photo->id]),
    ]);
});

it('leaves a photo with an alt text alone, and one left without on purpose', function (Closure $photo): void {
    expect((new ArticlePhotoSource)->items(articleWithPhoto($photo()), new AttentionContext))->toBe([]);
})->with([
    'with an alt text' => [static fn (): Media => Media::factory()->create(['alt' => 'Leden aan de tafels'])],
    'decorative' => [static fn (): Media => Media::factory()->create(['alt' => null, 'decorative' => true])],
]);

it('leaves a page of the tree alone, also without a photo', function (): void {
    expect((new ArticlePhotoSource)->items(Page::factory()->create(), new AttentionContext))->toBe([]);
});

it('reads only the places it was handed, so a list asks the database nothing more', function (): void {
    $article = articleWithPhoto(Media::factory()->create(['alt' => null]));
    $loaded = Page::query()->with('usagesWithoutAlt')->findOrFail($article->id);

    DB::enableQueryLog();

    expect((new ArticlePhotoSource)->items($loaded, new AttentionContext))->toHaveCount(1)
        ->and(DB::getQueryLog())->toBe([]);
});
