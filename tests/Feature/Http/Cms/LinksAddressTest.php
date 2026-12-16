<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\LinkSearch;
use Made\CmsPackage\Content\Enums\LinkFilter;
use Made\CmsPackage\Content\Enums\LinkView;
use Made\CmsPackage\Http\Cms\LinksAddress;

it('reads the view, the filter and what is open', function (): void {
    expect(LinksAddress::read(['filter' => 'external', 'link' => '12']))->toEqual(new LinkSearch(LinkView::Destinations, LinkFilter::External, 12))
        ->and(LinksAddress::read(['view' => 'pages', 'page' => '7']))->toEqual(new LinkSearch(LinkView::Pages, null, null, 7));
});

it('leaves out what it does not know', function (): void {
    expect(LinksAddress::read(['view' => 'lijst', 'filter' => ['broken'], 'link' => '-1', 'page' => 'x']))->toEqual(new LinkSearch)
        ->and(LinksAddress::shown(['shown' => 'veel']))->toBe(50)
        ->and(LinksAddress::shown(['shown' => '150']))->toBe(150);
});

it('leads to a destination at its panel and to a page at its row', function (): void {
    expect(LinksAddress::destination())->toBe('/made-cms/links')
        ->and(LinksAddress::destination(12))->toBe('/made-cms/links?link=12#made-cms-afwerken')
        ->and(LinksAddress::destination(12, LinkFilter::All, 100))->toBe('/made-cms/links?filter=all&link=12&shown=100#made-cms-afwerken')
        ->and(LinksAddress::destination(filter: LinkFilter::Internal))->toBe('/made-cms/links?filter=internal')
        ->and(LinksAddress::page())->toBe('/made-cms/links?view=pages')
        ->and(LinksAddress::page(7))->toBe('/made-cms/links?view=pages&page=7#made-cms-pagina-7');
});

it('holds only what belongs to its view, also as the fields of a form', function (): void {
    expect(LinksAddress::query(new LinkSearch(LinkView::Pages, LinkFilter::Broken, 12, 7)))->toBe(['view' => 'pages', 'filter' => 'broken', 'page' => '7'])
        ->and(LinksAddress::query(new LinkSearch(LinkView::Destinations, null, 12, 7), 100))->toBe(['link' => '12', 'shown' => '100']);
});

it('reads back what it wrote', function (LinkSearch $search): void {
    parse_str((string) parse_url(LinksAddress::url($search), PHP_URL_QUERY), $query);

    expect(LinksAddress::read($query))->toEqual($search);
})->with([
    'a destination' => [new LinkSearch(LinkView::Destinations, LinkFilter::Broken, 12)],
    'a page' => [new LinkSearch(LinkView::Pages, LinkFilter::All, null, 7)],
    'nothing' => [new LinkSearch],
]);
