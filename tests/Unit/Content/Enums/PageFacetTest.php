<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\OtherMenus;
use Made\CmsPackage\Content\Data\PageSearch;
use Made\CmsPackage\Content\Data\PageTags;
use Made\CmsPackage\Content\Data\TagSummary;
use Made\CmsPackage\Content\Enums\PageFacet;
use Made\CmsPackage\Content\Enums\PageStatus;

function noMenus(): OtherMenus
{
    return new OtherMenus([]);
}

function noTags(): PageTags
{
    return new PageTags([], []);
}

it('answers to the status its pill says: a hidden page that was never published is a draft', function (): void {
    expect(PageFacet::Status->optionsOf(pageNode(1, '/', status: PageStatus::Published), noMenus(), noTags()))->toBe(['live'])
        ->and(PageFacet::Status->optionsOf(pageNode(2, '/privacy', status: PageStatus::Published, hidden: true), noMenus(), noTags()))->toBe(['hidden'])
        ->and(PageFacet::Status->optionsOf(pageNode(3, '/jeugd', hidden: true), noMenus(), noTags()))->toBe(['draft']);
});

it('answers to the main menu and every other menu it is in, in the order of the config', function (): void {
    $menus = new OtherMenus(['footer' => [1, 2], 'topbalk' => [3, 1]]);

    expect(PageFacet::Menu->optionsOf(pageNode(1, '/'), $menus, noTags()))->toBe(['main', 'footer', 'topbalk'])
        ->and(PageFacet::Menu->optionsOf(pageNode(2, '/contact', inMenu: false), $menus, noTags()))->toBe(['footer'])
        ->and(PageFacet::Menu->optionsOf(pageNode(4, '/privacy'), $menus, noTags()))->toBe(['main']);
});

it('answers to no menu when it is in none of them', function (): void {
    expect(PageFacet::Menu->optionsOf(pageNode(5, '/bedankt', inMenu: false), new OtherMenus(['footer' => [1]]), noTags()))
        ->toBe([PageSearch::NO_MENU]);
});

it('answers to its page type, or to no type as an ordinary page', function (): void {
    expect(PageFacet::Type->optionsOf(pageNode(1, '/teams', type: 'team'), noMenus(), noTags()))->toBe(['team'])
        ->and(PageFacet::Type->optionsOf(pageNode(2, '/contact'), noMenus(), noTags()))->toBe([PageSearch::NO_TYPE]);
});

it('answers to the ids of its tags, none without tags', function (): void {
    $tags = new PageTags([new TagSummary(7, 'Actie', 1), new TagSummary(3, 'Nakijken', 1)], [1 => [7, 3]]);

    expect(PageFacet::Tags->optionsOf(pageNode(1, '/'), noMenus(), $tags))->toBe(['7', '3'])
        ->and(PageFacet::Tags->optionsOf(pageNode(2, '/contact'), noMenus(), $tags))->toBe([]);
});
