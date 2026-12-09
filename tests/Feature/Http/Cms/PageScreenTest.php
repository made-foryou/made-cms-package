<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\PageScreen;

it('edits a page of the tree from the pages screen and goes back to its own screen', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    expect(PageScreen::of($page))->toBe(Screen::Pages)
        ->and(PageScreen::url($page))->toBe('/made-cms/pages/'.$page->id)
        ->and(PageScreen::schedule($page))->toBe('/made-cms/pages/'.$page->id.'#made-cms-basis');
});

it('edits an article of a collection from the news screen and goes back to the screen of the article', function (): void {
    $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->create();

    expect(PageScreen::of($article))->toBe(Screen::News)
        ->and(PageScreen::url($article))->toBe('/made-cms/news/'.$article->id)
        ->and(PageScreen::schedule($article))->toBe('/made-cms/news/'.$article->id.'#made-cms-publiceren');
});

it('names the screens a page is edited from', function (): void {
    expect(PageScreen::SCREENS)->toBe([Screen::Pages, Screen::News]);
});
