<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\ArticleDate;
use Made\CmsPackage\Content\Exceptions\ArticleDateInFuture;
use Made\CmsPackage\Content\Exceptions\ArticleNotDated;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Page;

final class ChangeArticleDate
{
    use AsAction;

    /**
     * Gives an article another day, today or before: a later day is what planning its publication is for. It holds for
     * the site at once, outside the draft, and the order of the articles follows it.
     *
     * The article keeps its time of day, so its place among the articles of that day stays; on today a time that has
     * not come yet becomes now. The calendar date of the day is taken as it is, never moved to another time zone;
     * today and the time of day read in the time zone of the application, which Laravel sets to app.timezone. Only
     * an article with a date (its first publication gives one, PutDraftLive) gets another; the same day writes
     * nothing. It reads the article again with its row locked and decides from that.
     *
     * @throws NotAnArticle when the page is a page of the tree
     * @throws ArticleNotDated when the article was never published
     * @throws ArticleDateInFuture when the day is after today
     */
    public function handle(Page $page, ArticleDate $date): Page
    {
        DB::transaction(static function () use ($page, $date): void {
            $stored = Page::query()->whereKey($page->getKey())->lockForUpdate()->firstOrFail();
            $page->setRawAttributes($stored->getAttributes(), sync: true);

            if ($page->collection === null) {
                throw NotAnArticle::for($page);
            }

            if ($page->dated_at === null) {
                throw ArticleNotDated::for($page);
            }

            $dated = self::moment($page, $page->dated_at, $date->day->toDateString());

            if ($dated->equalTo($page->dated_at)) {
                return;
            }

            $page->dated_at = $dated;

            NotePageEditor::run($page, $date->editorId);
            $page->save();
        });

        return $page;
    }

    /**
     * @throws ArticleDateInFuture
     */
    private static function moment(Page $page, CarbonImmutable $dated, string $day): CarbonImmutable
    {
        $zone = date_default_timezone_get();
        $now = CarbonImmutable::now($zone)->startOfSecond();

        if ($day > $now->toDateString()) {
            throw ArticleDateInFuture::for($page, $day);
        }

        $moment = CarbonImmutable::parse($day.' '.$dated->setTimezone($zone)->format('H:i:s'), $zone);

        return $moment->greaterThan($now) ? $now : $moment;
    }
}
