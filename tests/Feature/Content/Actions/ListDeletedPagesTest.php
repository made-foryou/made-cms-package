<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\ListDeletedPages;
use Made\CmsPackage\Content\Data\DeletedPage;
use Made\CmsPackage\Content\Data\DeletedPages;
use Made\CmsPackage\Content\Models\Page;

it('lists the deleted pages, most recently deleted first', function (): void {
    $older = Page::factory()->at('/a')->create(['slug' => 'a']);
    $newer = Page::factory()->at('/b')->create(['slug' => 'b']);
    Page::factory()->at('/c')->create(['slug' => 'c']);

    $this->travelTo(now()->subHour(), fn () => DeletePage::run($older));
    DeletePage::run($newer);

    expect(array_map(fn (DeletedPage $page): int => $page->id, ListDeletedPages::run()->pages))->toBe([$newer->id, $older->id]);
});

it('gives the address a page gets back from the pages above it', function (): void {
    $home = Page::factory()->at('/')->create(['slug' => 'home']);
    $about = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create(['title' => 'Team', 'slug' => 'team']);
    $top = Page::factory()->under($home)->at('/nieuws')->create(['slug' => 'nieuws']);

    DeletePage::run($team);
    DeletePage::run($top);

    $pages = collect(ListDeletedPages::run()->pages)->keyBy('id');

    expect($pages[$team->id]->formerPath->value)->toBe('/over-ons/team')
        ->and($pages[$team->id]->title)->toBe('Team')
        ->and($pages[$team->id]->parentDeleted)->toBeFalse()
        ->and($pages[$top->id]->formerPath->value)->toBe('/nieuws');
});

it('builds the address through deleted pages above it', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create(['slug' => 'team']);

    DeletePage::run($team);
    DeletePage::run($about);

    $pages = collect(ListDeletedPages::run()->pages)->keyBy('id');

    expect($pages[$team->id]->formerPath->value)->toBe('/over-ons/team')
        ->and($pages[$team->id]->parentDeleted)->toBeTrue()
        ->and($pages[$about->id]->parentDeleted)->toBeFalse();
});

it('lists the deleted pages of the tree apart from the deleted articles of a collection', function (): void {
    useCollections();
    $overview = newsOverview();
    $page = Page::factory()->at('/contact')->create(['slug' => 'contact']);
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);
    DeletePage::run($page);
    DeletePage::run($article);

    $ids = static fn (DeletedPages $pages): array => array_map(static fn (DeletedPage $each): int => $each->id, $pages->pages);
    $deleted = ListDeletedPages::run();

    expect($ids($deleted))->toEqualCanonicalizing([$page->id, $article->id])
        ->and($ids($deleted->inTree()))->toBe([$page->id])
        ->and($ids($deleted->ofCollection('nieuws')))->toBe([$article->id])
        ->and($ids($deleted->ofCollection('blog')))->toBe([]);
});

it('gives the address an article gets back under the overview page there is now', function (): void {
    useCollections();
    $former = newsOverview();
    $article = Page::factory()->article($former)->at('/nieuws/open-dag')->create(['title' => 'Open *dag*', 'slug' => 'open-dag']);
    DeletePage::run($article);
    $former->forceFill(['type' => null])->save();
    newsOverview('/actueel');

    $listed = ListDeletedPages::run()->ofCollection('nieuws')->pages[0];

    expect($listed->formerPath->value)->toBe('/actueel/open-dag')
        ->and($listed->title)->toBe('Open *dag*')
        ->and($listed->collection)->toBe('nieuws')
        ->and($listed->parentDeleted)->toBeFalse();
});

it('says an article cannot come back while there is no overview page, also when its own is deleted', function (Closure $setUp): void {
    useCollections();
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);
    DeletePage::run($article);
    $setUp($overview);

    $listed = ListDeletedPages::run()->ofCollection('nieuws')->pages[0];

    expect($listed->parentDeleted)->toBeTrue()
        ->and($listed->formerPath->value)->toBe('/nieuws/open-dag');
})->with([
    'deleted' => [fn (Page $overview) => DeletePage::run($overview)],
    'without its type' => [fn (Page $overview) => $overview->forceFill(['type' => null])->save()],
]);

it('lists pages deleted at the same second by their id, newest first', function (): void {
    $this->freezeSecond();
    $first = Page::factory()->at('/a')->create(['slug' => 'a']);
    $second = Page::factory()->at('/b')->create(['slug' => 'b']);
    DeletePage::run($first);
    DeletePage::run($second);

    expect(array_map(fn (DeletedPage $page): int => $page->id, ListDeletedPages::run()->pages))->toBe([$second->id, $first->id]);
});

it('lists no pages that are not deleted', function (): void {
    Page::factory()->at('/a')->create();

    expect(ListDeletedPages::run()->pages)->toBe([]);
});
