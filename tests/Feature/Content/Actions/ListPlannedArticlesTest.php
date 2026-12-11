<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Content\Actions\ListPlannedArticles;
use Made\CmsPackage\Content\Data\PlannedArticleDescription;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Tests\Fixtures\Collections\Valid\News;

beforeEach(function (): void {
    useCollections();
    $this->overview = newsOverview();
    $this->moment = CarbonImmutable::parse('2026-12-20 09:00:00');
});

it('lists the planned articles, the first moment first, then the lowest id', function (): void {
    $later = Page::factory()->article($this->overview)->scheduledAt($this->moment->addDay())->create(['title' => 'Later']);
    $first = Page::factory()->article($this->overview)->scheduledAt($this->moment)->create(['title' => 'Eerst']);
    $same = Page::factory()->article($this->overview)->scheduledAt($this->moment)->create(['title' => 'Tegelijk']);

    $planned = ListPlannedArticles::run(new News);

    expect(array_map(fn (PlannedArticleDescription $article): int => $article->id, $planned))->toBe([$first->id, $same->id, $later->id])
        ->and(array_map(fn (PlannedArticleDescription $article): string => $article->title, $planned))->toBe(['Eerst', 'Tegelijk', 'Later'])
        ->and($planned[0]->publishAt->toDateTimeString())->toBe('2026-12-20 09:00:00');
});

it('lists an article taken off the site that is planned again, and no other article', function (): void {
    $again = Page::factory()->article($this->overview)->scheduledAt($this->moment)->datedAt($this->moment->subMonth())->create();
    Page::factory()->article($this->overview)->published()->scheduledAt($this->moment)->create();
    Page::factory()->article($this->overview)->create();
    Page::factory()->article($this->overview)->scheduledAt($this->moment)->hidden()->create();
    Page::factory()->article($this->overview)->scheduledAt($this->moment)->deletedAt(now())->create();
    Page::factory()->article($this->overview, 'blog')->scheduledAt($this->moment)->create();
    Page::factory()->under($this->overview)->scheduledAt($this->moment)->create();

    expect(array_map(fn (PlannedArticleDescription $article): int => $article->id, ListPlannedArticles::run(new News)))->toBe([$again->id]);
});

it('gives only the title, the moment, the photo and the category, never the text', function (): void {
    Storage::fake('public');
    $photo = Media::factory()->withAlt('De sporthal')->create(['path' => 'media/01k9/sporthal.webp', 'width' => 1600, 'height' => 1000]);
    Page::factory()->article($this->overview)->scheduledAt($this->moment)->withPhoto($photo)
        ->withDraft([storedStrip('hero', ['intro' => 'Nog geheim.'])])
        ->create(['title' => 'De *najaarscompetitie*', 'summary' => 'Ook geheim.']);

    $planned = ListPlannedArticles::run(new News)[0];

    expect(array_keys(get_object_vars($planned)))->toBe(['id', 'title', 'publishAt', 'photo', 'category'])
        ->and($planned->title)->toBe('De *najaarscompetitie*')
        ->and($planned->photo['url'] ?? null)->toBe(Storage::disk('public')->url('media/01k9/sporthal.webp'))
        ->and($planned->photo['alt'] ?? null)->toBe('De sporthal');
});

it('finds the photos of every planned article at once', function (): void {
    Storage::fake('public');
    Page::factory()->count(3)->article($this->overview)->scheduledAt($this->moment)
        ->sequence(fn (): array => ['photo_id' => Media::factory()->create()->id])
        ->create();
    DB::enableQueryLog();

    $planned = ListPlannedArticles::run(new News);

    $media = array_filter(DB::getQueryLog(), fn (array $query): bool => str_contains($query['query'], quoted('cms_media')));

    expect(array_filter($planned, fn (PlannedArticleDescription $article): bool => $article->photo !== null))->toHaveCount(3)
        ->and($media)->toHaveCount(1);
});

it('gives each planned article its category', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    Page::factory()->article($this->overview)->scheduledAt($this->moment)->create(['category_id' => $youth->id]);
    Page::factory()->article($this->overview)->scheduledAt($this->moment->addDay())->create();

    $planned = ListPlannedArticles::run(new News);

    expect($planned[0]->category?->id)->toBe($youth->id)
        ->and($planned[0]->category?->slug)->toBe('jeugd')
        ->and($planned[0]->category?->name)->toBe('Jeugd')
        ->and($planned[1]->category)->toBeNull();
});

it('lists the planned articles of one category, and all of them for a category that is not there', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $camp = Page::factory()->article($this->overview)->scheduledAt($this->moment)->create(['category_id' => $youth->id]);
    $other = Page::factory()->article($this->overview)->scheduledAt($this->moment->addDay())->create();

    $ids = fn (?string $category): array => array_map(fn (PlannedArticleDescription $article): int => $article->id, ListPlannedArticles::run(new News, $category));

    expect($ids('jeugd'))->toBe([$camp->id])
        ->and($ids('weg'))->toBe([$camp->id, $other->id])
        ->and($ids(null))->toBe([$camp->id, $other->id]);
});
