<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ListOfferedPageTypes;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\PageTypes\PageType;

beforeEach(function (): void {
    useCollections();
});

/**
 * @return list<string>
 */
function offeredTypes(?Page $page = null): array
{
    return array_map(static fn (PageType $type): string => $type->key(), ListOfferedPageTypes::run($page));
}

it('offers every page type while no page lists the articles of a collection', function (): void {
    expect(offeredTypes())->toBe(['landing', 'nieuwsoverzicht', 'team']);
});

it('no longer offers the overview type of a collection once a page has it', function (): void {
    newsOverview();
    $about = Page::factory()->at('/over-ons')->create();

    expect(offeredTypes())->toBe(['landing', 'team'])
        ->and(offeredTypes($about))->toBe(['landing', 'team']);
});

it('keeps offering the overview type to the page that has it', function (): void {
    $overview = newsOverview();

    expect(offeredTypes($overview))->toBe(['landing', 'nieuwsoverzicht', 'team']);
});

it('offers a page type to more pages when no collection lists its articles on it', function (): void {
    useCollectionsWith();
    newsOverview();

    expect(offeredTypes())->toBe(['landing', 'nieuwsoverzicht', 'team']);
});
