<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\PutPageInMenu;
use Made\CmsPackage\Content\Exceptions\PageNotFound;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
});

/**
 * @return list<int>
 */
function footerOrder(string $menu = 'footer'): array
{
    return MenuItem::query()->inMenu($menu)->inMenuOrder()->pluck('page_id')->map(intval(...))->all();
}

it('puts a page last in a menu', function (): void {
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();
    $privacy = Page::factory()->inOtherMenu('footer', 1)->create();
    $page = Page::factory()->create();

    PutPageInMenu::run($page, 'footer');

    expect(footerOrder())->toBe([$contact->id, $privacy->id, $page->id])
        ->and(MenuItem::query()->ofPage($page)->value('position'))->toBe(2);
});

it('leaves the tree and the time of the last change of the page as they are', function (): void {
    $page = Page::factory()->inMenu(false)->create(['updated_at' => now()->subDay()]);
    $before = $page->updated_at;

    PutPageInMenu::run($page, 'footer');

    expect($page->refresh()->updated_at->equalTo($before))->toBeTrue()
        ->and($page->in_menu)->toBeFalse();
});

it('keeps the place of a page that is in the menu already', function (): void {
    $page = Page::factory()->inOtherMenu('footer', 0)->create();
    $other = Page::factory()->inOtherMenu('footer', 1)->create();

    PutPageInMenu::run($page, 'footer');

    expect(footerOrder())->toBe([$page->id, $other->id])
        ->and(MenuItem::query()->count())->toBe(2);
});

it('puts a page right after another page of the menu', function (): void {
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();
    $privacy = Page::factory()->inOtherMenu('footer', 1)->create();
    $copy = Page::factory()->create();

    PutPageInMenu::run($copy, 'footer', after: $contact->id);

    expect(footerOrder())->toBe([$contact->id, $copy->id, $privacy->id]);
});

it('puts a page last when the page it should follow is not in the menu', function (): void {
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();
    $copy = Page::factory()->create();

    PutPageInMenu::run($copy, 'footer', after: Page::factory()->create()->id);

    expect(footerOrder())->toBe([$contact->id, $copy->id]);
});

it('counts on after the place of a deleted page, which keeps its row', function (): void {
    $kept = Page::factory()->inOtherMenu('footer', 0)->create();
    Page::factory()->inOtherMenu('footer', 1)->deletedAt(now())->create();
    $page = Page::factory()->create();

    PutPageInMenu::run($page, 'footer');

    expect(MenuItem::query()->ofPage($page)->value('position'))->toBe(2)
        ->and(MenuItem::query()->inMenu('footer')->ofPagesNotDeleted()->inMenuOrder()->pluck('page_id')->all())->toBe([$kept->id, $page->id]);
});

it('refuses the main menu and a menu the site does not name', function (string $menu): void {
    expect(fn () => PutPageInMenu::run(Page::factory()->create(), $menu))->toThrow(UnknownMenu::class);

    expect(MenuItem::query()->count())->toBe(0);
})->with([Menus::MAIN, 'sidebar']);

it('puts a page in by its id and hands it back, and refuses a deleted page or one that is not there', function (): void {
    $page = Page::factory()->create(['title' => 'Lid worden']);
    $deleted = Page::factory()->deletedAt(now())->create();

    $put = PutPageInMenu::run($page->id, 'footer');

    expect(footerOrder())->toBe([$page->id])
        ->and($put->id)->toBe($page->id)
        ->and($put->title)->toBe('Lid worden')
        ->and(PutPageInMenu::run($page, 'footer')->id)->toBe($page->id)
        ->and(fn () => PutPageInMenu::run($deleted->id, 'footer'))->toThrow(PageNotFound::class, "Page [{$deleted->id}] is not on the site.")
        ->and(fn () => PutPageInMenu::run(missingId(), 'footer'))->toThrow(PageNotFound::class);
});

it('never puts an article of a collection in a menu', function (): void {
    $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->create();

    expect(fn () => PutPageInMenu::run($article, 'footer'))->toThrow(PageNotFound::class)
        ->and(footerOrder())->toBe([]);
});
