<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\FindFreeSlug;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageSlug;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

it('gives the slug itself while its address is free', function (): void {
    expect(FindFreeSlug::run(PagePath::fromString('/nieuws'), 'uitslagen')->value)->toBe('uitslagen');
});

it('numbers the slug from two while its address is taken', function (): void {
    Page::factory()->at('/nieuws/uitslagen')->create(['slug' => 'uitslagen']);
    Page::factory()->at('/nieuws/uitslagen-2')->create(['slug' => 'uitslagen-2']);

    expect(FindFreeSlug::run(PagePath::fromString('/nieuws'), 'uitslagen')->value)->toBe('uitslagen-3');
});

it('looks under the parent only', function (): void {
    Page::factory()->at('/uitslagen')->create(['slug' => 'uitslagen']);

    expect(FindFreeSlug::run(PagePath::fromString('/nieuws'), 'uitslagen')->value)->toBe('uitslagen')
        ->and(FindFreeSlug::run(PagePath::fromString('/'), 'uitslagen')->value)->toBe('uitslagen-2');
});

it('passes by the address of a redirect, so that a proposal never removes one', function (): void {
    Redirect::factory()->at('/nieuws/uitslagen')->toUrl('https://www.nttb.nl')->create();

    expect(FindFreeSlug::run(PagePath::fromString('/nieuws'), 'uitslagen')->value)->toBe('uitslagen-2');
});

it('puts an ending before the number', function (): void {
    Page::factory()->at('/team-kopie')->create(['slug' => 'team-kopie']);

    expect(FindFreeSlug::run(PagePath::fromString('/'), 'team', '-kopie')->value)->toBe('team-kopie-2');
});

it('shortens its own part so that a slug keeps its ending and its number', function (): void {
    $slug = str_repeat('a', PageSlug::MAX_LENGTH);
    Page::factory()->at('/nieuws/'.$slug)->create(['slug' => $slug]);

    $free = FindFreeSlug::run(PagePath::fromString('/nieuws'), $slug);

    expect($free->value)->toBe(str_repeat('a', PageSlug::MAX_LENGTH - 2).'-2')
        ->and(mb_strlen($free->value))->toBe(PageSlug::MAX_LENGTH);
});

it('shortens its own part so that the address fits', function (): void {
    $parent = PagePath::fromString('/'.str_repeat('a', 120).'/'.str_repeat('b', 120));

    $free = FindFreeSlug::run($parent, str_repeat('c', 20));

    expect($free->value)->toBe(str_repeat('c', 12))
        ->and(mb_strlen($parent->child($free->value)->value))->toBe(PagePath::MAX_LENGTH);
});

it('refuses when nothing of the slug fits at the address of the parent', function (): void {
    $parent = PagePath::fromString('/'.str_repeat('a', 120).'/'.str_repeat('b', 120).'/'.str_repeat('d', 12));

    FindFreeSlug::run($parent, 'team', '-kopie');
})->throws(PagePathTooLong::class);
