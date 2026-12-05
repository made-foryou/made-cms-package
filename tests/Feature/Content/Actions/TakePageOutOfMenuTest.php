<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\TakePageOutOfMenu;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
});

it('takes a page out of a menu, and the pages after it close up', function (): void {
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();
    $privacy = Page::factory()->inOtherMenu('footer', 1)->inOtherMenu('top-bar')->create();
    $terms = Page::factory()->inOtherMenu('footer', 2)->create();

    TakePageOutOfMenu::run($privacy, 'footer');

    expect(MenuItem::query()->inMenu('footer')->inMenuOrder()->get(['page_id', 'position'])->map(fn (MenuItem $item): array => [$item->page_id, $item->position])->all())
        ->toBe([[$contact->id, 0], [$terms->id, 1]])
        ->and(MenuItem::query()->ofPage($privacy)->pluck('menu')->all())->toBe(['top-bar']);
});

it('leaves a page out that is not in the menu', function (): void {
    $other = Page::factory()->inOtherMenu('footer', 3)->create();

    TakePageOutOfMenu::run(Page::factory()->create(), 'footer');

    expect(MenuItem::query()->ofPage($other)->value('position'))->toBe(3);
});

it('refuses a menu the site does not name', function (): void {
    expect(fn () => TakePageOutOfMenu::run(Page::factory()->create(), 'sidebar'))->toThrow(UnknownMenu::class);
});
