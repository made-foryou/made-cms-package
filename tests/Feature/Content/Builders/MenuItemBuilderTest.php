<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

it('reads the rows of one menu in their order, the first row for the same place first', function (): void {
    $contact = Page::factory()->inOtherMenu('footer', 1)->create();
    $privacy = Page::factory()->inOtherMenu('footer', 0)->create();
    $terms = Page::factory()->inOtherMenu('footer', 1)->create();
    Page::factory()->inOtherMenu('top-bar', 0)->create();

    expect(MenuItem::query()->inMenu('footer')->inMenuOrder()->pluck('page_id')->all())
        ->toBe([$privacy->id, $contact->id, $terms->id]);
});

it('reads the rows of one page', function (): void {
    $page = Page::factory()->inOtherMenu('footer')->inOtherMenu('top-bar')->create();
    Page::factory()->inOtherMenu('footer')->create();

    expect(MenuItem::query()->ofPage($page)->orderBy('menu')->pluck('menu')->all())->toBe(['footer', 'top-bar']);
});

it('leaves out the rows of a deleted page, which keeps them', function (): void {
    $kept = Page::factory()->inOtherMenu('footer')->create();
    Page::factory()->inOtherMenu('footer', 1)->deletedAt(now())->create();

    expect(MenuItem::query()->inMenu('footer')->ofPagesNotDeleted()->orderBy('id')->pluck('page_id')->all())->toBe([$kept->id])
        ->and(MenuItem::query()->inMenu('footer')->count())->toBe(2);
});

it('gives the highest place in a menu, or null without a row', function (): void {
    Page::factory()->inOtherMenu('footer', 0)->create();
    Page::factory()->inOtherMenu('footer', 3)->create();

    expect(MenuItem::query()->inMenu('footer')->highestPosition())->toBe(3)
        ->and(MenuItem::query()->inMenu('top-bar')->highestPosition())->toBeNull();
});
