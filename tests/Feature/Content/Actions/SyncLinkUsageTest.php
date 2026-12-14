<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ResolveLinks;
use Made\CmsPackage\Content\Actions\SyncLinkUsage;
use Made\CmsPackage\Content\Enums\LinkTextSource;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Tests\Fixtures\Strips\Columns;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Nested\Cards;

beforeEach(function (): void {
    useStripTypes();
});

/**
 * @return list<array<string, mixed>>
 */
function linkUsagesOf(Page $page): array
{
    return LinkUsage::query()->onPage($page)->orderBy('version')->orderBy('field')->get()
        ->map(static fn (LinkUsage $usage): array => [$usage->version, $usage->strip_id, $usage->field, $usage->link_id, $usage->text, $usage->text_source, $usage->deviates])
        ->all();
}

it('keeps a row for every place a destination is linked to, in the published version and the draft', function (): void {
    [$bond, $about] = Link::factory()->count(2)->create()->all();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['kop' => 'Speel mee', 'actie' => ['text' => 'Bond', 'link' => ['link' => $bond->id, 'new_tab' => false]]], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Speel mee', 'knoppen' => [['id' => 'k1', 'gaat_naar' => ['link' => $about->id]], ['id' => 'k2', 'tekst' => 'Oud', 'gaat_naar' => ['url' => '/oud']]]], id: 'a')])
        ->create();

    SyncLinkUsage::run($page);

    expect(linkUsagesOf($page))->toBe([
        [UsageVersion::Draft, 'a', 'knoppen.k1.gaat_naar', $about->id, 'Speel mee', LinkTextSource::Summary, false],
        [UsageVersion::Published, 'a', 'actie.link', $bond->id, 'Bond', LinkTextSource::Button, true],
    ]);
});

it('writes only what changed', function (): void {
    [$bond, $about] = Link::factory()->count(2)->create()->all();
    $page = Page::factory()->published()->withStrips([
        storedStrip('hero', ['actie' => ['text' => 'Bond', 'link' => ['link' => $bond->id]], 'knoppen' => [['id' => 'k1', 'tekst' => 'Over ons', 'gaat_naar' => ['link' => $about->id]]]], id: 'a'),
    ])->create();
    SyncLinkUsage::run($page);
    $kept = LinkUsage::query()->where('field', 'actie.link')->sole();

    $page->strips = [storedStrip('hero', ['actie' => ['text' => 'Bond', 'link' => ['link' => $bond->id]], 'knoppen' => [['id' => 'k1', 'tekst' => 'Wie we zijn', 'gaat_naar' => ['link' => $about->id]]]], id: 'a')];
    SyncLinkUsage::run($page);

    expect(LinkUsage::query()->where('field', 'actie.link')->sole()->id)->toBe($kept->id)
        ->and(LinkUsage::query()->where('field', 'knoppen.k1.gaat_naar')->sole()->text)->toBe('Wie we zijn');

    $page->strips = [];
    SyncLinkUsage::run($page);

    expect(linkUsagesOf($page))->toBe([]);
});

it('keeps the places of a strip whose type left the catalogue, as its values hold them', function (): void {
    [$bond, $about] = Link::factory()->count(2)->create()->all();
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['knoppen' => [['id' => 'k1', 'tekst' => 'Bond', 'gaat_naar' => ['link' => $bond->id]]]], id: 'a')])->create();
    SyncLinkUsage::run($page);

    $page->strips = [storedStrip('hero', ['knoppen' => [['id' => 'k1', 'tekst' => 'Bond', 'gaat_naar' => ['link' => $about->id]]]], id: 'a')];
    app()->instance(StripTypes::class, new StripTypes([new Cards]));
    SyncLinkUsage::run($page);

    expect(linkUsagesOf($page))->toBe([[UsageVersion::Published, 'a', 'knoppen.k1.gaat_naar', $about->id, 'Bond', LinkTextSource::Summary, false]]);
});

it('gives a destination that is not there no row', function (): void {
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['actie' => ['text' => 'Weg', 'link' => ['link' => missingId()]]], id: 'a')])->create();

    SyncLinkUsage::run($page);

    expect(linkUsagesOf($page))->toBe([]);
});

it('gives a link in a field its item hides no row', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Columns]));
    [$bond, $schedule] = Link::factory()->count(2)->create()->all();
    $page = Page::factory()->published()->withStrips([storedStrip('kolommen', ['knoppen' => [
        ['id' => 'k1', 'tekst' => 'Bond', 'soort' => 'pagina', 'link' => ['link' => $bond->id]],
        ['id' => 'k2', 'tekst' => 'Schema', 'soort' => 'bestand', 'link' => ['link' => $schedule->id]],
    ]], id: 'a')])->create();

    SyncLinkUsage::run($page);

    expect(linkUsagesOf($page))->toBe([
        [UsageVersion::Published, 'a', 'knoppen.k1.link', $bond->id, 'Bond', LinkTextSource::Summary, false],
    ]);
});

it('keeps a row for a link to the address of an article, as a link to that article', function (): void {
    $article = Page::factory()->article(Page::factory()->at('/nieuws')->create())->published()->at('/nieuws/open-dag')->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['kop' => 'Kom langs', 'actie' => ['text' => 'Open dag', 'link' => ['url' => '/nieuws/open-dag']]], id: 'a')])
        ->create();

    ResolveLinks::run($page);
    $page->save();
    SyncLinkUsage::run($page);

    $link = Link::query()->where('page_id', $article->id)->sole();

    expect(linkUsagesOf($page))->toBe([[UsageVersion::Published, 'a', 'actie.link', $link->id, 'Open dag', LinkTextSource::Button, false]]);
});
