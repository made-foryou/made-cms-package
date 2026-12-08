<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\UpdateArticleListing;
use Made\CmsPackage\Content\Data\ArticleListing;
use Made\CmsPackage\Content\Enums\PagePlace;
use Made\CmsPackage\Content\Enums\ShareImageRefusal;
use Made\CmsPackage\Content\Exceptions\ArticlePhotoRefused;
use Made\CmsPackage\Content\Exceptions\ArticleSummaryTooLong;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaUsage;
use Made\CmsPackage\Content\Models\Page;

/**
 * What an article shows in the list of articles, as stored, with the file the place of its photo holds.
 *
 * @return array{photo: int|null, place: int|null, summary: string|null}
 */
function storedListing(Page $article): array
{
    $stored = Page::query()->findOrFail($article->id);

    return [
        'photo' => $stored->photo_id,
        'place' => MediaUsage::query()->onPage($article)->where('field', PagePlace::Photo->value)->value('media_id'),
        'summary' => $stored->summary,
    ];
}

function listedArticle(): Page
{
    return Page::factory()->article(Page::factory()->create())->create();
}

it('gives an article its photo and its summary at once, the photo with its place in the usage', function (): void {
    $media = Media::factory()->create();
    $article = listedArticle();

    $result = UpdateArticleListing::run($article, new ArticleListing(photoId: $media->id, summary: '  De open dag was een succes.  '));

    expect($result)->toBe($article)
        ->and($article->photo_id)->toBe($media->id)
        ->and(storedListing($article))->toBe(['photo' => $media->id, 'place' => $media->id, 'summary' => 'De open dag was een succes.']);
});

it('takes the photo and the summary away again', function (): void {
    $media = Media::factory()->create();
    $article = listedArticle();
    UpdateArticleListing::run($article, new ArticleListing(photoId: $media->id, summary: 'Een succes.'));

    UpdateArticleListing::run($article, new ArticleListing(photoId: null, summary: '   '));

    expect(storedListing($article))->toBe(['photo' => null, 'place' => null, 'summary' => null])
        ->and(MediaUsage::query()->where('media_id', $media->id)->exists())->toBeFalse();
});

it('keeps the share image and the places of the strips of the article', function (): void {
    useStripTypes();
    [$hero, $shared, $photo] = Media::factory()->count(3)->create()->all();
    $article = Page::factory()->article(Page::factory()->create())->withShareImage($shared)
        ->withStrips([storedStrip('hero', ['foto' => $hero->id], id: 'h')])->create();

    UpdateArticleListing::run($article, new ArticleListing(photoId: $photo->id, summary: null));

    expect(MediaUsage::query()->onPage($article)->orderBy('media_id')->pluck('media_id')->all())
        ->toBe([$hero->id, $shared->id, $photo->id]);
});

it('refuses a summary longer than Google shows and keeps what the article had', function (): void {
    $article = listedArticle();
    UpdateArticleListing::run($article, new ArticleListing(photoId: null, summary: 'Een succes.'));
    $media = Media::factory()->create();

    expect(fn () => UpdateArticleListing::run($article, new ArticleListing(photoId: $media->id, summary: str_repeat('a', 156))))
        ->toThrow(ArticleSummaryTooLong::class)
        ->and(storedListing($article))->toBe(['photo' => null, 'place' => null, 'summary' => 'Een succes.']);
});

it('refuses a file a shared link cannot show and keeps what the article had', function (Closure $file, ShareImageRefusal $refusal): void {
    $kept = Media::factory()->create();
    $article = listedArticle();
    UpdateArticleListing::run($article, new ArticleListing(photoId: $kept->id, summary: 'Een succes.'));

    try {
        UpdateArticleListing::run($article, new ArticleListing(photoId: $file(), summary: 'Iets anders.'));
        $this->fail('The file was taken.');
    } catch (ArticlePhotoRefused $refused) {
        expect($refused->reason)->toBe($refusal);
    }

    expect(storedListing($article))->toBe(['photo' => $kept->id, 'place' => $kept->id, 'summary' => 'Een succes.'])
        ->and($article->photo_id)->toBe($kept->id)
        ->and(MediaUsage::query()->count())->toBe(1);
})->with([
    'a file that is gone' => [fn (): int => missingId(), ShareImageRefusal::Gone],
    'a document' => [fn (): int => Media::factory()->document()->create()->id, ShareImageRefusal::NotAnImage],
    'a drawing' => [fn (): int => Media::factory()->create(['mime' => 'image/svg+xml'])->id, ShareImageRefusal::Drawing],
]);

it('refuses a page of the tree, which has no list to be in', function (): void {
    $page = Page::factory()->create();

    expect(fn () => UpdateArticleListing::run($page, new ArticleListing(photoId: null, summary: 'Een succes.')))
        ->toThrow(NotAnArticle::class)
        ->and(Page::query()->findOrFail($page->id)->summary)->toBeNull();
});

it('writes nothing when the article already shows that photo and summary', function (): void {
    $before = Editor::factory()->create();
    $media = Media::factory()->create();
    $article = Page::factory()->article(Page::factory()->create())->withPhoto($media)
        ->create(['summary' => 'Een succes.', 'updated_by' => $before->id]);
    $updated = $article->updated_at;
    $this->travel(1)->minute();

    UpdateArticleListing::run($article, new ArticleListing(photoId: $media->id, summary: 'Een succes.', editorId: Editor::factory()->create()->id));

    $stored = Page::query()->findOrFail($article->id);

    expect($stored->updated_at?->equalTo($updated))->toBeTrue()
        ->and($stored->updated_by)->toBe($before->id);
});

it('notes the editor who changed what the article shows in the list', function (): void {
    $editor = Editor::factory()->create();
    $article = listedArticle();

    UpdateArticleListing::run($article, new ArticleListing(photoId: null, summary: 'Een succes.', editorId: $editor->id));

    expect(Page::query()->findOrFail($article->id)->updated_by)->toBe($editor->id);
});

it('compares with the article as it is stored, never with a model loaded before', function (): void {
    $media = Media::factory()->create();
    $article = listedArticle();
    UpdateArticleListing::run($article, new ArticleListing(photoId: $media->id, summary: null));
    $stale = Page::query()->findOrFail($article->id);
    UpdateArticleListing::run($article, new ArticleListing(photoId: null, summary: null));

    UpdateArticleListing::run($stale, new ArticleListing(photoId: $media->id, summary: null));

    expect(storedListing($article))->toBe(['photo' => $media->id, 'place' => $media->id, 'summary' => null]);
});

it('throws for an article that was deleted after it was loaded', function (): void {
    $article = listedArticle();
    Page::query()->whereKey($article->id)->forceDelete();

    UpdateArticleListing::run($article, new ArticleListing(photoId: null, summary: 'Een succes.'));
})->throws(ModelNotFoundException::class);

it('locks the article first, then reads every file of it in one go in the order of their ids', function (): void {
    useStripTypes();
    [$a, $b] = Media::factory()->count(2)->create()->all();
    $article = Page::factory()->article(Page::factory()->create())->withStrips([storedStrip('hero', ['foto' => $b->id], id: 'h')])->create();
    $reads = [];

    DB::listen(static function (QueryExecuted $query) use (&$reads): void {
        if (str_starts_with($query->sql, 'select')) {
            $reads[] = $query->sql;
        }
    });

    UpdateArticleListing::run($article, new ArticleListing(photoId: $a->id, summary: null));

    $files = array_values(array_filter($reads, static fn (string $sql): bool => str_contains($sql, 'from '.quoted('cms_media').' ')));

    expect($reads[0])->toContain('from '.quoted('cms_pages'))
        ->and($files[0])->toContain('order by '.quoted('id').' asc')
        ->and(count($files))->toBe(2);
});
