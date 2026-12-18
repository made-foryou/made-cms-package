<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\ListRecentWork;
use Made\CmsPackage\Content\Data\RecentWork;
use Made\CmsPackage\Content\Data\RecentWorkQuery;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useCollections();
    $this->editor = Editor::factory()->create();
});

/**
 * The titles of what the editor changed last, in the order the list gives them.
 *
 * @return list<string>
 */
function recentWorkTitles(int $editorId, bool $pages = true, bool $articles = true, int $limit = 3): array
{
    return array_map(
        fn (RecentWork $work): string => $work->title,
        ListRecentWork::run(new RecentWorkQuery($editorId, pages: $pages, articles: $articles, limit: $limit)),
    );
}

/**
 * A page of the tree that the editor changed a number of minutes before noon on 18 December.
 *
 * @param  array<string, mixed>  $attributes
 */
function pageChangedBy(int $editorId, string $title, int $minutesAgo, array $attributes = []): Page
{
    return Page::factory()->create([
        'title' => $title,
        'updated_by' => $editorId,
        'updated_at' => CarbonImmutable::parse('2026-12-18 12:00:00')->subMinutes($minutesAgo),
        ...$attributes,
    ]);
}

it('lists what the editor changed last, the newest first', function (): void {
    pageChangedBy($this->editor->id, 'Contact', 30);
    pageChangedBy($this->editor->id, 'Over ons', 5);
    pageChangedBy($this->editor->id, 'Openingstijden', 60);

    expect(recentWorkTitles($this->editor->id))->toBe(['Over ons', 'Contact', 'Openingstijden']);
});

it('leaves out what someone else or nobody changed last', function (): void {
    pageChangedBy($this->editor->id, 'Over ons', 5);
    pageChangedBy(Editor::factory()->create()->id, 'Contact', 1);
    Page::factory()->create(['title' => 'Openingstijden', 'updated_by' => null]);

    expect(recentWorkTitles($this->editor->id))->toBe(['Over ons']);
});

it('stops at the limit', function (): void {
    foreach (['Een', 'Twee', 'Drie', 'Vier'] as $minutes => $title) {
        pageChangedBy($this->editor->id, $title, $minutes);
    }

    expect(recentWorkTitles($this->editor->id, limit: 2))->toBe(['Een', 'Twee']);
});

it('puts the newest row first when two changes share a moment', function (): void {
    pageChangedBy($this->editor->id, 'Eerste', 10);
    pageChangedBy($this->editor->id, 'Tweede', 10);

    expect(recentWorkTitles($this->editor->id))->toBe(['Tweede', 'Eerste']);
});

it('lists pages and articles together, or only one of them', function (): void {
    $overview = newsOverview();
    pageChangedBy($this->editor->id, 'Over ons', 5);
    Page::factory()->article($overview)->create([
        'title' => 'De open dag',
        'updated_by' => $this->editor->id,
        'updated_at' => CarbonImmutable::parse('2026-12-18 11:58:00'),
    ]);

    expect(recentWorkTitles($this->editor->id))->toBe(['De open dag', 'Over ons'])
        ->and(recentWorkTitles($this->editor->id, articles: false))->toBe(['Over ons'])
        ->and(recentWorkTitles($this->editor->id, pages: false))->toBe(['De open dag'])
        ->and(recentWorkTitles($this->editor->id, pages: false, articles: false))->toBe([]);
});

it('leaves out a deleted page', function (): void {
    pageChangedBy($this->editor->id, 'Over ons', 5);
    pageChangedBy($this->editor->id, 'Weg', 1)->delete();

    expect(recentWorkTitles($this->editor->id))->toBe(['Over ons']);
});

it('gives the facts of each item, without words or links', function (): void {
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->scheduledAt(CarbonImmutable::parse('2026-12-20 09:00:00'))->create([
        'title' => 'De *open* dag',
        'updated_by' => $this->editor->id,
        'updated_at' => CarbonImmutable::parse('2026-12-18 11:58:00'),
    ]);
    $page = pageChangedBy($this->editor->id, 'Over ons', 30, ['hidden' => true, 'status' => PageStatus::Published]);

    [$first, $second] = ListRecentWork::run(new RecentWorkQuery($this->editor->id, pages: true, articles: true, limit: 3));

    expect($first)->toEqual(new RecentWork(
        id: $article->id,
        title: 'De *open* dag',
        collection: 'nieuws',
        status: PageStatus::Draft,
        hidden: false,
        publishAt: CarbonImmutable::parse('2026-12-20 09:00:00'),
        updatedAt: CarbonImmutable::parse('2026-12-18 11:58:00'),
    ))->and($second)->toEqual(new RecentWork(
        id: $page->id,
        title: 'Over ons',
        collection: null,
        status: PageStatus::Published,
        hidden: true,
        publishAt: null,
        updatedAt: CarbonImmutable::parse('2026-12-18 11:30:00'),
    ));
});
