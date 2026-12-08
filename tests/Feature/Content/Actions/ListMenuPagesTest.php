<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ListMenuPages;
use Made\CmsPackage\Content\Actions\MovePage;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Models\Page;

/**
 * @return list<int>
 */
function menuIds(PageTree $tree): array
{
    return array_map(fn (PageNode $node): int => $node->id, $tree->flatten());
}

it('lists the published pages in the menu in menu order, with the pages under them', function (): void {
    $contact = Page::factory()->published()->atPosition(2)->at('/contact')->create();
    $home = Page::factory()->published()->atPosition(0)->at('/')->create();
    $about = Page::factory()->published()->atPosition(1)->at('/over-ons')->create();
    $history = Page::factory()->published()->under($about)->atPosition(1)->at('/over-ons/geschiedenis')->create();
    $team = Page::factory()->published()->under($about)->atPosition(0)->at('/over-ons/team')->create();

    $menu = ListMenuPages::run();

    expect(array_map(fn (PageNode $node): int => $node->id, $menu->roots))->toBe([$home->id, $about->id, $contact->id])
        ->and(menuIds($menu))->toBe([$home->id, $about->id, $team->id, $history->id, $contact->id]);
});

it('leaves out a draft and the published pages under it', function (): void {
    $home = Page::factory()->published()->atPosition(0)->at('/')->create();
    $blog = Page::factory()->atPosition(1)->at('/blog')->create();
    Page::factory()->published()->under($blog)->at('/blog/nieuws')->create();
    $contact = Page::factory()->published()->atPosition(2)->at('/contact')->create();

    expect(menuIds(ListMenuPages::run()))->toBe([$home->id, $contact->id]);
});

it('leaves out a page outside the menu and the pages under it', function (): void {
    $home = Page::factory()->published()->atPosition(0)->at('/')->create();
    $privacy = Page::factory()->published()->inMenu(false)->atPosition(1)->at('/privacy')->create();
    Page::factory()->published()->under($privacy)->at('/privacy/cookies')->create();

    expect(menuIds(ListMenuPages::run()))->toBe([$home->id]);
});

it('leaves out a hidden page and the pages under it, whatever its menu switch says', function (): void {
    $home = Page::factory()->published()->atPosition(0)->at('/')->create();
    $privacy = Page::factory()->published()->hidden()->atPosition(1)->at('/privacy')->create();
    Page::factory()->published()->under($privacy)->at('/privacy/cookies')->create();
    $contact = Page::factory()->published()->atPosition(2)->at('/contact')->create();

    expect($privacy->in_menu)->toBeTrue()
        ->and(menuIds(ListMenuPages::run()))->toBe([$home->id, $contact->id]);
});

it('leaves out a deleted page', function (): void {
    $home = Page::factory()->published()->atPosition(0)->at('/')->create();
    Page::factory()->published()->trashed()->atPosition(1)->create();

    expect(menuIds(ListMenuPages::run()))->toBe([$home->id]);
});

it('follows the order of the pages screen', function (): void {
    $about = Page::factory()->published()->atPosition(0)->at('/over-ons')->create();
    $faq = Page::factory()->published()->atPosition(1)->at('/veelgestelde-vragen')->create();
    $blog = Page::factory()->published()->atPosition(2)->at('/blog')->create();

    MovePage::run($blog, parentId: null, position: 1);

    expect(menuIds(ListMenuPages::run()))->toBe([$about->id, $blog->id, $faq->id]);
});

describe('another menu', function (): void {
    beforeEach(function (): void {
        config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
    });

    it('lists its published pages visitors see in its own order, one level deep', function (): void {
        $about = Page::factory()->published()->atPosition(0)->at('/over-ons')->inOtherMenu('footer', 2)->create();
        $team = Page::factory()->published()->under($about)->at('/over-ons/team')->inOtherMenu('footer', 0)->create();
        $contact = Page::factory()->published()->inMenu(false)->atPosition(1)->at('/contact')->inOtherMenu('footer', 1)->create();
        Page::factory()->published()->atPosition(2)->at('/lid-worden')->inOtherMenu('top-bar')->create();

        $menu = ListMenuPages::run('footer');

        expect(menuIds($menu))->toBe([$team->id, $contact->id, $about->id])
            ->and(array_map(fn (PageNode $node): array => [$node->depth, $node->children], $menu->roots))->toBe([[0, []], [0, []], [0, []]])
            ->and($menu->roots[0]->path?->value)->toBe('/over-ons/team');
    });

    it('leaves out a draft, a hidden page and a deleted page, and keeps a page under a draft', function (): void {
        $draft = Page::factory()->atPosition(0)->at('/blog')->inOtherMenu('footer', 0)->create();
        $news = Page::factory()->published()->under($draft)->at('/blog/nieuws')->inOtherMenu('footer', 1)->create();
        Page::factory()->published()->hidden()->atPosition(1)->at('/privacy')->inOtherMenu('footer', 2)->create();
        Page::factory()->published()->trashed()->atPosition(2)->inOtherMenu('footer', 3)->create();

        expect(menuIds(ListMenuPages::run('footer')))->toBe([$news->id]);
    });

    it('is empty while no page is in it', function (): void {
        Page::factory()->published()->at('/')->inOtherMenu('footer')->create();

        expect(ListMenuPages::run('top-bar')->isEmpty())->toBeTrue();
    });

    it('refuses a menu the site does not name', function (): void {
        expect(fn () => ListMenuPages::run('sidebar'))->toThrow(UnknownMenu::class);
    });
});

it('never puts an article of a collection in the menu of the site', function (): void {
    $overview = newsOverview();
    Page::factory()->article($overview)->published()->inMenu()->at('/nieuws/open-dag')->create();

    expect(array_map(fn (PageNode $node): int => $node->id, ListMenuPages::run()->flatten()))->toBe([$overview->id]);
});
