<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\ListPagesUnderOverview;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useCollections();
    $this->overview = newsOverview();
});

it('lists the pages of the tree right under the overview page, in the order of the tree', function (): void {
    $second = Page::factory()->under($this->overview)->atPosition(1)->create();
    $first = Page::factory()->under($this->overview)->atPosition(0)->create();
    Page::factory()->under($first)->create();
    Page::factory()->article($this->overview)->create();
    Page::factory()->under($this->overview)->atPosition(2)->deletedAt(CarbonImmutable::now())->create();
    Page::factory()->create();

    expect(ListPagesUnderOverview::run('nieuws'))->toBe([$first->id, $second->id]);
});

it('refuses a collection the site does not have and a site without an overview page', function (): void {
    expect(fn () => ListPagesUnderOverview::run('blog'))->toThrow(UnknownCollection::class);

    $this->overview->update(['type' => null]);

    expect(fn () => ListPagesUnderOverview::run('nieuws'))->toThrow(OverviewPageMissing::class);
});
