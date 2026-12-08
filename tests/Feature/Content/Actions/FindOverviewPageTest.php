<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\FindOverviewPage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Tests\Fixtures\Collections\Valid\News;

beforeEach(function (): void {
    useCollections();
});

it('finds no overview page while no page has the overview type', function (): void {
    Page::factory()->at('/over-ons')->create(['type' => 'team']);

    expect(FindOverviewPage::run(new News))->toBeNull();
});

it('finds the page of the overview type of a collection', function (): void {
    $overview = newsOverview();

    expect(FindOverviewPage::run(new News)?->id)->toBe($overview->id);
});

it('takes the page with the lowest id when two pages got the overview type at the same moment', function (): void {
    $first = newsOverview('/nieuws');
    newsOverview('/blog');

    expect(FindOverviewPage::run(new News)?->id)->toBe($first->id);
});

it('passes over a deleted page of the overview type', function (): void {
    DeletePage::run(newsOverview());

    expect(FindOverviewPage::run(new News))->toBeNull();
});
