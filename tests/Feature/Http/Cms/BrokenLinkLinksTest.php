<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\BrokenLinkLinks;

it('sends an editor to Links to mend a broken link, else to its strip, else nowhere', function (array $screens, ?Screen $screen): void {
    expect(BrokenLinkLinks::screen($screens, Page::factory()->create()))->toBe($screen);
})->with([
    'whoever opens Links' => [[Screen::Pages, Screen::Links], Screen::Links],
    'only Links' => [[Screen::Links], Screen::Links],
    'whoever opens only the pages' => [[Screen::Pages, Screen::Media], Screen::Pages],
    'neither' => [[Screen::MetaTags], null],
]);

it('sends an editor to the strip of an article only when they open the news', function (array $screens, ?Screen $screen): void {
    expect(BrokenLinkLinks::screen($screens, Page::factory()->article(newsOverview())->create()))->toBe($screen);
})->with([
    'whoever opens the news' => [[Screen::News], Screen::News],
    'whoever opens only the pages' => [[Screen::Pages, Screen::Media], null],
]);

it('gives the address of Links, of the strip in the edit shell, or none', function (): void {
    $page = Page::factory()->create();

    expect(BrokenLinkLinks::url([Screen::Links], $page, 'c'))->toBe('/made-cms/links?view=pages&page='.$page->id.'#made-cms-pagina-'.$page->id)
        ->and(BrokenLinkLinks::url([Screen::Pages], $page, 'c'))->toBe('/made-cms/pages/'.$page->id.'/edit?strip=c')
        ->and(BrokenLinkLinks::url([Screen::Pages], $page, null))->toBe('/made-cms/pages/'.$page->id.'/edit')
        ->and(BrokenLinkLinks::url([Screen::Media], $page, 'c'))->toBeNull();
});
