<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\DescribePageRemoval;
use Made\CmsPackage\Content\Actions\ListPages;
use Made\CmsPackage\Content\Actions\SyncLinkUsage;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PageRemoval;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
});

function removalOf(Page $page): PageRemoval
{
    return DescribePageRemoval::run($page, ListPages::run());
}

it('removes a page that was never published and that nothing points at in one step', function (): void {
    $page = Page::factory()->at('/jeugd')->create();

    $removal = removalOf($page);

    expect($removal->published)->toBeFalse()
        ->and($removal->references->isEmpty())->toBeTrue()
        ->and($removal->asksDestination())->toBeFalse()
        ->and($removal->blocked())->toBeFalse();
});

it('asks where visitors go for a published page, proposing the page above and offering every other published page', function (): void {
    $home = Page::factory()->published()->atPosition(0)->at('/')->create(['title' => 'Home', 'slug' => 'home']);
    $about = Page::factory()->published()->atPosition(1)->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    $location = Page::factory()->published()->under($about)->atPosition(0)->at('/over-ons/locatie')->create(['title' => 'Locatie', 'slug' => 'locatie']);
    Page::factory()->under($about)->atPosition(1)->at('/over-ons/nieuw')->create(['title' => 'Nieuw', 'slug' => 'nieuw']);

    $removal = removalOf($location);

    expect($removal->asksDestination())->toBeTrue()
        ->and($removal->suggestion?->id)->toBe($about->id)
        ->and($removal->suggestionAbove)->toBeTrue()
        ->and(array_map(static fn (PageNode $node): int => $node->id, $removal->choices))->toBe([$home->id, $about->id]);
});

it('passes a draft above by and proposes the published page above it', function (): void {
    $club = Page::factory()->published()->at('/vereniging')->create(['slug' => 'vereniging']);
    $draft = Page::factory()->under($club)->at('/vereniging/bestuur')->create(['slug' => 'bestuur']);
    $page = Page::factory()->published()->under($draft)->at('/vereniging/bestuur/leden')->create(['slug' => 'leden']);

    expect(removalOf($page)->suggestion?->id)->toBe($club->id);
});

it('proposes the home page for a page with nothing published above it, and nothing without a published home page', function (): void {
    $page = Page::factory()->published()->at('/locatie')->create(['slug' => 'locatie']);

    expect(removalOf($page)->suggestion)->toBeNull();

    $home = Page::factory()->published()->at('/')->create(['slug' => 'home']);
    $removal = removalOf($page);

    expect($removal->suggestion?->id)->toBe($home->id)
        ->and($removal->suggestionAbove)->toBeFalse();
});

it('asks where visitors go when a page that was never published is linked to', function (): void {
    $page = Page::factory()->at('/jeugd')->create();
    $link = Link::factory()->toPage($page)->create();
    $other = Page::factory()->published()->at('/teams')->withStrips([storedStrip('hero', ['actie' => ['text' => 'Jeugd', 'link' => ['link' => $link->id]]], id: 'a')])->create();
    SyncLinkUsage::run($other);

    expect(removalOf($page)->asksDestination())->toBeTrue();
});

it('counts the pages under it, which keep it from going', function (): void {
    $teams = Page::factory()->published()->at('/teams')->create(['slug' => 'teams']);
    Page::factory()->under($teams)->count(3)->sequence(fn ($sequence): array => ['slug' => 'team-'.$sequence->index])->create();

    $removal = removalOf($teams);

    expect($removal->children)->toBe(3)
        ->and($removal->blocked())->toBeTrue();
});

it('proposes the overview page for an article and offers every other published page and article', function (): void {
    $home = Page::factory()->published()->atPosition(0)->at('/')->create(['slug' => 'home']);
    $overview = Page::factory()->published()->atPosition(1)->at('/nieuws')->create(['slug' => 'nieuws', 'type' => 'nieuwsoverzicht']);
    $article = Page::factory()->article($overview)->published()->datedAt(now()->subDays(2))->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);
    $other = Page::factory()->article($overview)->published()->datedAt(now()->subDay())->at('/nieuws/kerst')->create(['slug' => 'kerst']);
    Page::factory()->article($overview)->at('/nieuws/concept')->create(['slug' => 'concept']);

    $removal = DescribePageRemoval::run($article, ListPages::run(articles: true));

    expect($removal->published)->toBeTrue()
        ->and($removal->suggestion?->id)->toBe($overview->id)
        ->and($removal->suggestionAbove)->toBeTrue()
        ->and($removal->children)->toBe(0)
        ->and(array_map(static fn (PageNode $node): int => $node->id, $removal->choices))->toEqualCanonicalizing([$home->id, $overview->id, $other->id]);
});

it('asks where visitors go for an article taken off the site', function (): void {
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->datedAt(now()->subDay())->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);

    $removal = DescribePageRemoval::run($article, ListPages::run(articles: true));

    expect($removal->published)->toBeTrue()
        ->and($removal->asksDestination())->toBeTrue();
});

it('proposes the home page for an article whose overview page is not on the site', function (): void {
    $home = Page::factory()->published()->at('/')->create(['slug' => 'home']);
    $overview = Page::factory()->at('/nieuws')->create(['slug' => 'nieuws', 'type' => 'nieuwsoverzicht']);
    $article = Page::factory()->article($overview)->published()->datedAt(now()->subDay())->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);

    $removal = DescribePageRemoval::run($article, ListPages::run(articles: true));

    expect($removal->suggestion?->id)->toBe($home->id)
        ->and($removal->suggestionAbove)->toBeFalse();
});

it('counts the articles under the overview page of a collection, which keep it from going', function (): void {
    $overview = newsOverview();
    Page::factory()->article($overview)->at('/nieuws/open-dag')->create();
    Page::factory()->article($overview)->at('/nieuws/kerst')->create();
    Page::factory()->article($overview)->trashed()->create();

    $removal = removalOf($overview);

    expect($removal->articles)->toBe(2)
        ->and($removal->children)->toBe(0)
        ->and($removal->blocked())->toBeTrue();
});
