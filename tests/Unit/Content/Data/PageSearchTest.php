<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\PageSearch;
use Made\CmsPackage\Content\Enums\PageFacet;
use Made\CmsPackage\Content\Enums\PageFilter;
use Made\CmsPackage\Content\Enums\PageState;

it('shows every page without a text, a filter or a choice', function (): void {
    expect((new PageSearch)->isFiltered())->toBeFalse();
});

it('shows less than every page with a text, a filter or a choice in any list', function (PageSearch $search): void {
    expect($search->isFiltered())->toBeTrue();
})->with([
    'text' => [new PageSearch(text: 'team')],
    'filter' => [new PageSearch(filters: [PageFilter::Attention])],
    'status' => [new PageSearch(states: [PageState::Live])],
    'menu' => [new PageSearch(menus: [PageSearch::NO_MENU])],
    'type' => [new PageSearch(types: ['team'])],
    'tags' => [new PageSearch(tags: [3])],
]);

it('gives what is chosen in each list as the values of its options', function (): void {
    $search = new PageSearch(states: [PageState::Live, PageState::Hidden], menus: ['main', 'footer'], types: [PageSearch::NO_TYPE], tags: [3, 12]);

    expect($search->chosen(PageFacet::Status))->toBe(['live', 'hidden'])
        ->and($search->chosen(PageFacet::Menu))->toBe(['main', 'footer'])
        ->and($search->chosen(PageFacet::Type))->toBe(['no_type'])
        ->and($search->chosen(PageFacet::Tags))->toBe(['3', '12']);
});
