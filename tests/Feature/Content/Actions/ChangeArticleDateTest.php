<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\ChangeArticleDate;
use Made\CmsPackage\Content\Data\ArticleDate;
use Made\CmsPackage\Content\Exceptions\ArticleDateInFuture;
use Made\CmsPackage\Content\Exceptions\ArticleNotDated;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Page;

function datedArticle(?string $dated = '2026-10-15 09:30:00'): Page
{
    $article = Page::factory()->article(Page::factory()->published()->at('/nieuws')->create())->published()->at('/nieuws/open-dag');

    return ($dated === null ? $article : $article->datedAt(CarbonImmutable::parse($dated)))->create();
}

function storedDate(Page $article): ?string
{
    return Page::query()->findOrFail($article->id)->dated_at?->toDateTimeString();
}

it('gives an article another day and keeps the time of day, so the order within a day stays', function (): void {
    $this->freezeSecond();
    $this->travelTo(CarbonImmutable::parse('2026-12-09 14:00:00'));
    $editor = Editor::factory()->create();
    $article = datedArticle();

    $result = ChangeArticleDate::run($article, new ArticleDate(CarbonImmutable::parse('2026-09-01'), $editor->id));

    expect($result)->toBe($article)
        ->and(storedDate($article))->toBe('2026-09-01 09:30:00')
        ->and(Page::query()->findOrFail($article->id)->updated_by)->toBe($editor->id);
});

it('takes today, and now when the time of day has not come yet', function (string $now, string $dated): void {
    $this->travelTo(CarbonImmutable::parse($now));
    $article = datedArticle('2026-10-15 09:30:00');

    ChangeArticleDate::run($article, new ArticleDate(CarbonImmutable::parse('2026-12-09')));

    expect(storedDate($article))->toBe($dated);
})->with([
    'the time has passed' => ['2026-12-09 14:00:00', '2026-12-09 09:30:00'],
    'the time is still to come' => ['2026-12-09 08:15:00', '2026-12-09 08:15:00'],
]);

it('refuses a day after today, which planning is for', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-09 23:59:00'));
    $article = datedArticle();

    expect(fn () => ChangeArticleDate::run($article, new ArticleDate(CarbonImmutable::parse('2026-12-10'))))
        ->toThrow(ArticleDateInFuture::class)
        ->and(storedDate($article))->toBe('2026-10-15 09:30:00');
});

it('refuses an article without a date, which gets its date when it is published', function (): void {
    $article = datedArticle(null);

    expect(fn () => ChangeArticleDate::run($article, new ArticleDate(CarbonImmutable::parse('2026-09-01'))))
        ->toThrow(ArticleNotDated::class);
});

it('refuses a page of the tree, which is not an article', function (): void {
    $page = Page::factory()->published()->at('/teams')->create();

    expect(fn () => ChangeArticleDate::run($page, new ArticleDate(CarbonImmutable::parse('2026-09-01'))))
        ->toThrow(NotAnArticle::class);
});

it('writes nothing when the day stays the same', function (): void {
    $this->freezeSecond();
    $article = datedArticle();
    $updatedAt = Page::query()->findOrFail($article->id)->updated_at?->toDateTimeString();
    $this->travel(5)->minutes();

    ChangeArticleDate::run($article, new ArticleDate(CarbonImmutable::parse('2026-10-15'), Editor::factory()->create()->id));

    $stored = Page::query()->findOrFail($article->id);

    expect($stored->updated_at?->toDateTimeString())->toBe($updatedAt)
        ->and($stored->updated_by)->toBeNull();
});

it('reads the day and today in the time zone of the site, also around midnight', function (): void {
    config(['app.timezone' => 'Europe/Amsterdam']);
    date_default_timezone_set('Europe/Amsterdam');

    try {
        // 00:30 in Amsterdam is still the day before in UTC.
        $this->travelTo(CarbonImmutable::parse('2026-12-10 00:30:00', 'Europe/Amsterdam'));
        $article = datedArticle();
        $article->forceFill(['dated_at' => CarbonImmutable::parse('2026-10-15 23:45:00', 'Europe/Amsterdam')])->save();

        ChangeArticleDate::run($article, new ArticleDate(CarbonImmutable::parse('2026-12-09', 'Europe/Amsterdam')));
        $yesterday = Page::query()->findOrFail($article->id)->dated_at;

        ChangeArticleDate::run($article, new ArticleDate(CarbonImmutable::parse('2026-12-10', 'Europe/Amsterdam')));
        $today = Page::query()->findOrFail($article->id)->dated_at;

        expect($yesterday?->setTimezone('Europe/Amsterdam')->toDateTimeString())->toBe('2026-12-09 23:45:00')
            ->and($today?->setTimezone('Europe/Amsterdam')->toDateTimeString())->toBe('2026-12-10 00:30:00');
    } finally {
        date_default_timezone_set('UTC');
    }
});
