<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\MovePageInMenu;
use Made\CmsPackage\Content\Exceptions\InvalidMenuPosition;
use Made\CmsPackage\Content\Exceptions\PageNotInMenu;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
});

/**
 * @return list<int>
 */
function menuOrderOf(string $menu): array
{
    return MenuItem::query()->inMenu($menu)->ofPagesNotDeleted()->inMenuOrder()->pluck('page_id')->map(intval(...))->all();
}

it('puts a page at another place in a menu, and the others close up', function (): void {
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();
    $privacy = Page::factory()->inOtherMenu('footer', 1)->create();
    $terms = Page::factory()->inOtherMenu('footer', 2)->inOtherMenu('top-bar', 0)->create();
    $news = Page::factory()->inOtherMenu('top-bar', 1)->create();

    MovePageInMenu::run($terms, 'footer', 0);

    expect(menuOrderOf('footer'))->toBe([$terms->id, $contact->id, $privacy->id])
        ->and(MenuItem::query()->inMenu('footer')->inMenuOrder()->pluck('position')->all())->toBe([0, 1, 2])
        ->and(menuOrderOf('top-bar'))->toBe([$terms->id, $news->id]);
});

it('moves a page last and leaves the tree as it is', function (): void {
    $first = Page::factory()->atPosition(0)->inOtherMenu('footer', 0)->create();
    $second = Page::factory()->atPosition(1)->inOtherMenu('footer', 1)->create();

    MovePageInMenu::run($first, 'footer', 1);

    expect(menuOrderOf('footer'))->toBe([$second->id, $first->id])
        ->and($first->refresh()->position)->toBe(0);
});

it('counts the places among the pages that are not deleted', function (): void {
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();
    Page::factory()->inOtherMenu('footer', 1)->deletedAt(now())->create();
    $terms = Page::factory()->inOtherMenu('footer', 2)->create();

    MovePageInMenu::run($contact, 'footer', 1);

    expect(menuOrderOf('footer'))->toBe([$terms->id, $contact->id]);
});

it('refuses a place outside the menu', function (int $position): void {
    $page = Page::factory()->inOtherMenu('footer', 0)->create();
    Page::factory()->inOtherMenu('footer', 1)->create();

    expect(fn () => MovePageInMenu::run($page, 'footer', $position))
        ->toThrow(InvalidMenuPosition::class, "Place [{$position}] is outside menu [footer] for page [{$page->id}]; use 0 to 1.");
})->with([-1, 2]);

it('refuses a page that is not in the menu, and a menu the site does not name', function (): void {
    $page = Page::factory()->inOtherMenu('footer')->create();

    expect(fn () => MovePageInMenu::run($page, 'top-bar', 0))->toThrow(PageNotInMenu::class)
        ->and(fn () => MovePageInMenu::run($page, 'sidebar', 0))->toThrow(UnknownMenu::class);
});
