<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ListOtherMenus;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
});

it('lists the pages of every menu in its order, drafts and hidden pages included', function (): void {
    $contact = Page::factory()->published()->inOtherMenu('footer', 1)->inOtherMenu('top-bar', 0)->create();
    $privacy = Page::factory()->published()->hidden()->inOtherMenu('footer', 0)->create();
    $draft = Page::factory()->inOtherMenu('footer', 2)->create();

    $menus = ListOtherMenus::run();

    expect($menus->pages)->toBe(['footer' => [$privacy->id, $contact->id, $draft->id], 'top-bar' => [$contact->id]])
        ->and($menus->menusOf($contact->id))->toBe(['footer', 'top-bar'])
        ->and($menus->menusOf($draft->id))->toBe(['footer'])
        ->and($menus->holds($draft->id))->toBeTrue();
});

it('keeps the order of the config and an empty menu', function (): void {
    config(['made-cms-package.menus' => ['top-bar' => 'Topbalk', 'footer' => 'Footermenu', 'legal' => 'Juridisch']]);
    $page = Page::factory()->inOtherMenu('footer')->inOtherMenu('top-bar')->create();

    expect(ListOtherMenus::run()->pages)->toBe(['top-bar' => [$page->id], 'footer' => [$page->id], 'legal' => []])
        ->and(ListOtherMenus::run()->menusOf($page->id))->toBe(['top-bar', 'footer']);
});

it('leaves out a deleted page and a menu the site no longer names', function (): void {
    $kept = Page::factory()->inOtherMenu('footer')->create();
    $deleted = Page::factory()->inOtherMenu('footer', 1)->deletedAt(now())->create();
    MenuItem::factory()->for($kept)->create(['menu' => 'sidebar']);

    expect(ListOtherMenus::run()->pages)->toBe(['footer' => [$kept->id], 'top-bar' => []])
        ->and(ListOtherMenus::run()->holds($deleted->id))->toBeFalse();
});

it('has no menus while the site names none', function (): void {
    config(['made-cms-package.menus' => []]);
    Page::factory()->inOtherMenu('footer')->create();

    expect(ListOtherMenus::run()->pages)->toBe([]);
});
