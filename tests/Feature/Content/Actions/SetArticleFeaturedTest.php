<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\SetArticleFeatured;
use Made\CmsPackage\Content\Data\ArticleFeaturing;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Page;

function articleToFeature(): Page
{
    $overview = Page::factory()->published()->at('/nieuws')->create();

    return Page::factory()->article($overview)->published()->at('/nieuws/open-dag')
        ->datedAt(CarbonImmutable::parse('2026-10-15 09:00:00'))->create();
}

function isStoredFeatured(Page $article): bool
{
    return Page::query()->withTrashed()->findOrFail($article->id)->featured;
}

it('features an article at once and notes the editor', function (): void {
    $editor = Editor::factory()->create();
    $article = articleToFeature();

    $result = SetArticleFeatured::run($article, new ArticleFeaturing(featured: true, editorId: $editor->id));

    expect($result)->toBe($article)
        ->and($article->featured)->toBeTrue()
        ->and(isStoredFeatured($article))->toBeTrue()
        ->and(Page::query()->findOrFail($article->id)->updated_by)->toBe($editor->id);
});

it('takes featuring off again', function (): void {
    $article = articleToFeature();
    $article->forceFill(['featured' => true])->save();

    SetArticleFeatured::run($article, new ArticleFeaturing(featured: false));

    expect(isStoredFeatured($article))->toBeFalse();
});

it('features an article that is not on the site yet, outside its draft', function (string $state): void {
    $overview = Page::factory()->published()->at('/nieuws')->create();
    $factory = Page::factory()->article($overview)->withDraft([storedStrip(id: 'concept')]);
    $article = ($state === 'planned' ? $factory->scheduledAt(CarbonImmutable::parse('2026-12-20 09:00:00')) : $factory)->create();

    SetArticleFeatured::run($article, new ArticleFeaturing(featured: true));

    $stored = Page::query()->findOrFail($article->id);

    expect($stored->featured)->toBeTrue()
        ->and($stored->draft_strips)->not->toBeNull();
})->with(['draft', 'planned']);

it('writes nothing when the article stays as it is', function (): void {
    $this->freezeSecond();
    $article = articleToFeature();
    $updatedAt = Page::query()->findOrFail($article->id)->updated_at?->toDateTimeString();
    $this->travel(5)->minutes();

    SetArticleFeatured::run($article, new ArticleFeaturing(featured: false, editorId: Editor::factory()->create()->id));

    $stored = Page::query()->findOrFail($article->id);

    expect($stored->updated_at?->toDateTimeString())->toBe($updatedAt)
        ->and($stored->updated_by)->toBeNull();
});

it('refuses a page of the tree, which is not an article', function (): void {
    $page = Page::factory()->published()->at('/teams')->create();

    expect(fn () => SetArticleFeatured::run($page, new ArticleFeaturing(featured: true)))->toThrow(NotAnArticle::class)
        ->and(isStoredFeatured($page))->toBeFalse();
});

it('refuses an article that was deleted meanwhile', function (): void {
    $article = articleToFeature();
    Page::query()->whereKey($article->id)->update(['deleted_at' => now()]);

    expect(fn () => SetArticleFeatured::run($article, new ArticleFeaturing(featured: true)))->toThrow(ModelNotFoundException::class)
        ->and(isStoredFeatured($article))->toBeFalse();
});
