<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\SyncPageMenus;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk', 'legal' => 'Juridisch']]);
});

it('puts a page last in the menus it joins, takes it out of the menus it leaves and keeps its place in the others', function (): void {
    $other = Page::factory()->inOtherMenu('footer', 0)->inOtherMenu('top-bar', 0)->create();
    $page = Page::factory()->inOtherMenu('footer', 1)->inOtherMenu('legal', 0)->create();
    Page::factory()->inOtherMenu('footer', 2)->create();

    SyncPageMenus::run($page, ['footer', 'top-bar']);

    expect(MenuItem::query()->ofPage($page)->orderBy('menu')->get(['menu', 'position'])->map(fn (MenuItem $item): array => [$item->menu, $item->position])->all())
        ->toBe([['footer', 1], ['top-bar', 1]])
        ->and(MenuItem::query()->ofPage($other)->count())->toBe(2);
});

it('passes over a key the site does not name and keeps a menu the site no longer names', function (): void {
    $page = Page::factory()->create();
    MenuItem::factory()->for($page)->create(['menu' => 'sidebar']);

    SyncPageMenus::run($page, ['footer', 'main', 'unknown']);

    expect(MenuItem::query()->ofPage($page)->orderBy('menu')->pluck('menu')->all())->toBe(['footer', 'sidebar']);
});

it('takes a page out of every menu', function (): void {
    $page = Page::factory()->inOtherMenu('footer')->inOtherMenu('legal')->create();

    SyncPageMenus::run($page, []);

    expect(MenuItem::query()->ofPage($page)->count())->toBe(0);
});
