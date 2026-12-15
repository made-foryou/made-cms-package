<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ListPageReferences;
use Made\CmsPackage\Content\Actions\SyncLinkUsage;
use Made\CmsPackage\Content\Data\PageReferences;
use Made\CmsPackage\Content\Data\ReferringPage;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    useStripTypes();
});

/**
 * A page whose strips link to a destination, in the published version and, when given, in its draft.
 *
 * @param  list<array<string, mixed>>|null  $draft
 */
function pageWithLinksTo(Link $link, string $title, ?array $draft = null, bool $deleted = false): Page
{
    $button = static fn (Link $to): array => ['text' => 'Route', 'link' => ['link' => $to->id]];
    $factory = Page::factory()->published()->withStrips([storedStrip('hero', ['actie' => $button($link)], id: 'a')]);
    $page = ($draft === null ? $factory : $factory->withDraft($draft))->create(['title' => $title, 'deleted_at' => $deleted ? now() : null]);

    SyncLinkUsage::run($page);

    return $page;
}

it('names every other page that links to a page once, with the number of links and the redirects to it', function (): void {
    $location = Page::factory()->published()->at('/locatie')->create();
    $link = Link::factory()->toPage($location)->create();
    $home = pageWithLinksTo($link, 'Home', draft: [storedStrip('hero', ['actie' => ['text' => 'Route', 'link' => ['link' => $link->id]], 'knoppen' => [['id' => 'k1', 'tekst' => 'Kom langs', 'gaat_naar' => ['link' => $link->id]]]], id: 'a')]);
    $contact = pageWithLinksTo($link, 'Contact');
    Redirect::factory()->at('/locatie-oud')->create(['link_id' => $link->id]);

    expect(ListPageReferences::run($location))->toEqual(new PageReferences(
        pages: [new ReferringPage($contact->id, 'Contact'), new ReferringPage($home->id, 'Home')],
        links: 3,
        redirects: 1,
    ));
});

it('counts the links to the strips of a page as links to it', function (): void {
    $location = Page::factory()->published()->at('/locatie')->withStrips([storedStrip('hero', id: 'l')])->create();
    $home = pageWithLinksTo(Link::factory()->toStrip($location, 'l')->create(), 'Home');
    $contact = pageWithLinksTo(Link::factory()->toPage($location)->create(), 'Contact');

    expect(ListPageReferences::run($location))->toEqual(new PageReferences(
        pages: [new ReferringPage($contact->id, 'Contact'), new ReferringPage($home->id, 'Home')],
        links: 2,
        redirects: 0,
    ));
});

it('leaves out the page itself and the pages in the bin', function (): void {
    $location = Page::factory()->published()->at('/locatie')->withStrips([])->create();
    $link = Link::factory()->toPage($location)->create();
    pageWithLinksTo($link, 'Weggehaald', deleted: true);
    $location->forceFill(['strips' => [storedStrip('hero', ['actie' => ['text' => 'Hier', 'link' => ['link' => $link->id]]], id: 'b')]])->save();
    SyncLinkUsage::run($location);

    expect(ListPageReferences::run($location)->isEmpty())->toBeTrue();
});

it('finds nothing for a page nobody links to', function (): void {
    $page = Page::factory()->published()->at('/jeugd')->create();

    expect(ListPageReferences::run($page))->toEqual(new PageReferences(pages: [], links: 0, redirects: 0));
});
