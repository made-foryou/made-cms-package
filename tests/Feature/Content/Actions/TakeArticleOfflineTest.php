<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\PublishPage;
use Made\CmsPackage\Content\Actions\TakeArticleOffline;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Events\PageTakenOffline;
use Made\CmsPackage\Content\Exceptions\ArticleNotLive;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageVersion;
use Made\CmsPackage\Content\Models\Redirect;

function articleToTakeOff(): Page
{
    $overview = Page::factory()->published()->at('/nieuws')->create();

    return Page::factory()->article($overview)->published()->at('/nieuws/open-dag')
        ->datedAt(CarbonImmutable::parse('2026-10-15 09:00:00'))->withStrips([storedStrip(id: 'live')])->create();
}

it('keeps an article featured, so it is at the top again once it is back', function (): void {
    $article = articleToTakeOff();
    $article->forceFill(['featured' => true])->save();

    TakeArticleOffline::run($article);

    expect(Page::query()->findOrFail($article->id)->featured)->toBeTrue();
});

it('takes a live article off the site and keeps what it holds, so it can come back', function (): void {
    $this->freezeSecond();
    $editor = Editor::factory()->create();
    $article = articleToTakeOff();
    $article->forceFill(['draft_strips' => [storedStrip(id: 'concept')], 'published_at' => CarbonImmutable::parse('2026-10-20 10:00:00')])->save();
    PageVersion::factory()->create(['page_id' => $article->id]);
    $this->travel(5)->minutes();

    $result = TakeArticleOffline::run($article, $editor->id);

    $stored = Page::query()->findOrFail($article->id);

    expect($result)->toBe($article)
        ->and($stored->status)->toBe(PageStatus::Draft)
        ->and($stored->strips)->toBeStoredAs([storedStrip(id: 'live')])
        ->and($stored->draft_strips)->toBeStoredAs([storedStrip(id: 'concept')])
        ->and($stored->dated_at?->toDateTimeString())->toBe('2026-10-15 09:00:00')
        ->and($stored->published_at?->toDateTimeString())->toBe('2026-10-20 10:00:00')
        ->and($stored->updated_by)->toBe($editor->id)
        ->and($stored->updated_at?->toDateTimeString())->toBe(now()->toDateTimeString())
        ->and($stored->route?->path)->toBe('/nieuws/open-dag')
        ->and(PageVersion::query()->where('page_id', $article->id)->count())->toBe(1);
});

it('takes a plan and the note of a plan that failed along', function (): void {
    $article = articleToTakeOff();
    $article->forceFill([
        'publish_at' => now()->addDay(),
        'scheduled_by' => Editor::factory()->create()->id,
        'publish_failed_at' => CarbonImmutable::parse('2026-11-20 09:00:00'),
    ])->save();

    TakeArticleOffline::run($article);

    $stored = Page::query()->findOrFail($article->id);

    expect($stored->publish_at)->toBeNull()
        ->and($stored->scheduled_by)->toBeNull()
        ->and($stored->publish_failed_at)->toBeNull();
});

it('tells that the article went off the site, after the commit', function (): void {
    Event::fake([PageTakenOffline::class]);
    $article = articleToTakeOff();

    DB::transaction(function () use ($article): void {
        TakeArticleOffline::run($article);

        Event::assertNotDispatched(PageTakenOffline::class);
    });

    Event::assertDispatchedTimes(PageTakenOffline::class, 1);
    Event::assertDispatched(PageTakenOffline::class, fn (PageTakenOffline $event): bool => $event->page->is($article));
});

it('refuses an article that is not on the site, deciding from what is stored', function (): void {
    Event::fake([PageTakenOffline::class]);
    $article = articleToTakeOff();
    $loaded = Page::query()->findOrFail($article->id);
    $article->forceFill(['status' => PageStatus::Draft])->save();

    expect(fn () => TakeArticleOffline::run($loaded))->toThrow(ArticleNotLive::class);

    Event::assertNotDispatched(PageTakenOffline::class);
});

it('refuses a page of the tree, which is not an article', function (): void {
    $page = Page::factory()->published()->at('/teams')->create();

    expect(fn () => TakeArticleOffline::run($page))->toThrow(NotAnArticle::class)
        ->and(Page::query()->findOrFail($page->id)->status)->toBe(PageStatus::Published);
});

it('leaves an article in the bin alone', function (): void {
    $article = articleToTakeOff();
    $article->delete();

    expect(fn () => TakeArticleOffline::run($article))->toThrow(ModelNotFoundException::class);
});

it('answers visitors with not found until it is published again, and so does a redirect to it', function (): void {
    servePages();
    $article = articleToTakeOff();
    Redirect::factory()->at('/open-dag')->toPage($article)->create();

    $this->get('/nieuws/open-dag')->assertOk();

    TakeArticleOffline::run($article);

    $this->get('/nieuws/open-dag')->assertNotFound();
    $this->get('/open-dag')->assertNotFound();

    PublishPage::run($article);

    $this->get('/nieuws/open-dag')->assertOk();
    $this->get('/open-dag')->assertRedirect('/nieuws/open-dag');
});
