<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\DescribeLinkTarget;
use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\LinkTargetFile;
use Made\CmsPackage\Content\Data\LinkTargetPlace;
use Made\CmsPackage\Content\Data\LinkTargetStrip;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Enums\StripPresence;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Support\MediaLink;

beforeEach(function (): void {
    config(['app.url' => 'https://site.example']);
});

/**
 * @param  array<string, mixed>  $value
 */
function linkTarget(array $value): LinkTarget
{
    return LinkTarget::from($value) ?? throw new RuntimeException('No destination');
}

it('gives a destination that is not there yet the default of its kind and stores nothing', function (): void {
    $elsewhere = DescribeLinkTarget::run(linkTarget(['url' => 'https://elsewhere.example/agenda']));
    $mail = DescribeLinkTarget::run(linkTarget(['email' => 'info@site.example']));
    $page = DescribeLinkTarget::run(LinkTarget::page(Page::factory()->published()->create()->id));

    expect($elsewhere->linkId)->toBeNull()
        ->and($elsewhere->defaults->newTab)->toBeTrue()
        ->and($elsewhere->defaults->rel)->toBe([])
        ->and($elsewhere->standing)->toBe(LinkStanding::Unchecked)
        ->and($elsewhere->places)->toBe([])
        ->and($elsewhere->pages)->toBe(0)
        ->and($mail->defaults->newTab)->toBeFalse()
        ->and($mail->standing)->toBe(LinkStanding::Works)
        ->and($page->defaults->newTab)->toBeFalse()
        ->and($page->standing)->toBe(LinkStanding::Works)
        ->and(Link::query()->count())->toBe(0);
});

it('gives a destination that is there its own default and what its check found', function (): void {
    $link = ResolveLink::run(linkTarget(['url' => 'https://elsewhere.example/agenda']));
    $link?->forceFill(['new_tab' => false, 'sponsored' => true, 'check_status' => LinkCheckStatus::Works, 'response_ms' => 420, 'checked_at' => '2026-12-14 06:10:00'])->save();

    $description = DescribeLinkTarget::run(linkTarget(['url' => 'https://elsewhere.example/agenda']));

    expect($description->linkId)->not->toBeNull()
        ->and($description->defaults->newTab)->toBeFalse()
        ->and($description->defaults->rel)->toBe([LinkRel::Sponsored])
        ->and($description->standing)->toBe(LinkStanding::Works)
        ->and($description->responseMs)->toBe(420)
        ->and($description->checkedAt)->toEqual(CarbonImmutable::parse('2026-12-14 06:10:00'));
});

it('says on which other pages a destination stands, with the text of each place, once per place', function (): void {
    $link = ResolveLink::run(linkTarget(['url' => 'https://elsewhere.example/agenda'])) ?? throw new RuntimeException;
    [$here, $teams, $agenda, $binned] = [
        Page::factory()->create(['title' => 'Hier']),
        Page::factory()->create(['title' => 'Teams']),
        Page::factory()->create(['title' => 'Agenda']),
        Page::factory()->create(['title' => 'Oud']),
    ];
    LinkUsage::factory()->create(['link_id' => $link->id, 'page_id' => $here->id]);
    LinkUsage::factory()->create(['link_id' => $link->id, 'page_id' => $teams->id, 'strip_id' => 's1', 'text' => 'Bekijk de agenda']);
    LinkUsage::factory()->create(['link_id' => $link->id, 'page_id' => $teams->id, 'strip_id' => 's1', 'text' => 'De agenda', 'version' => UsageVersion::Draft]);
    LinkUsage::factory()->create(['link_id' => $link->id, 'page_id' => $teams->id, 'strip_id' => 's2', 'text' => 'Wedstrijden']);
    LinkUsage::factory()->create(['link_id' => $link->id, 'page_id' => $agenda->id, 'strip_id' => 's3', 'text' => null]);
    LinkUsage::factory()->create(['link_id' => $link->id, 'page_id' => $binned->id]);
    $binned->delete();

    $description = DescribeLinkTarget::run(linkTarget(['url' => 'https://elsewhere.example/agenda']), exceptPage: $here->id);

    expect(array_map(static fn (LinkTargetPlace $place): array => [$place->pageTitle, $place->text], $description->places))->toBe([
        ['Agenda', null],
        ['Teams', 'De agenda'],
        ['Teams', 'Wedstrijden'],
    ])->and($description->pages)->toBe(2);
});

it('lists a few places and counts every page', function (): void {
    $link = ResolveLink::run(linkTarget(['tel' => '+31 10 123 45 67'])) ?? throw new RuntimeException;

    foreach (range(1, DescribeLinkTarget::PLACES + 2) as $number) {
        LinkUsage::factory()->create(['link_id' => $link->id, 'page_id' => Page::factory()->create(['title' => 'Pagina '.$number])->id]);
    }

    $description = DescribeLinkTarget::run(linkTarget(['tel' => '+31 10 123 45 67']));

    expect($description->places)->toHaveCount(DescribeLinkTarget::PLACES)
        ->and($description->pages)->toBe(DescribeLinkTarget::PLACES + 2);
});

it('describes an address of the site as the page there, as a link to it becomes', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();

    $path = DescribeLinkTarget::run(linkTarget(['url' => '/over-ons']));
    $full = DescribeLinkTarget::run(linkTarget(['url' => 'https://site.example/over-ons']));
    $query = DescribeLinkTarget::run(linkTarget(['url' => '/over-ons?tab=1']));

    expect($path->target->kind)->toBe(LinkKind::Page)
        ->and($path->target->pageId)->toBe($page->id)
        ->and($full->target->pageId)->toBe($page->id)
        ->and($path->defaults->newTab)->toBeFalse()
        ->and($query->target->kind)->toBe(LinkKind::Address)
        ->and(Link::query()->count())->toBe(0);
});

it('describes a page that is in the bin or never published by its standing', function (): void {
    $draft = Page::factory()->create();
    $binned = Page::factory()->published()->create();
    $binned->delete();

    expect(DescribeLinkTarget::run(LinkTarget::page($draft->id))->standing)->toBe(LinkStanding::Draft)
        ->and(DescribeLinkTarget::run(LinkTarget::page($binned->id))->standing)->toBe(LinkStanding::InBin)
        ->and(DescribeLinkTarget::run(LinkTarget::page(missingId()))->standing)->toBe(LinkStanding::Gone);
});

it('names the page or article a destination goes to, with its address, also once the destination is stored', function (): void {
    useCollections();
    $teams = Page::factory()->published()->at('/teams')->create(['title' => 'Teams']);
    $article = Page::factory()->article(newsOverview())->at('/nieuws/open-dag')->create(['title' => 'De *open* dag']);
    $binned = Page::factory()->published()->at('/oud')->create(['title' => 'Oud']);
    ResolveLink::run(LinkTarget::page($teams->id));
    $binned->delete();

    $stored = DescribeLinkTarget::run(LinkTarget::page($teams->id))->page;
    $new = DescribeLinkTarget::run(LinkTarget::page($article->id))->page;

    expect($stored?->id)->toBe($teams->id)
        ->and($stored?->title)->toBe('Teams')
        ->and($stored?->path?->value)->toBe('/teams')
        ->and($stored?->article)->toBeFalse()
        ->and($new?->title)->toBe('De *open* dag')
        ->and($new?->path?->value)->toBe('/nieuws/open-dag')
        ->and($new?->article)->toBeTrue()
        ->and(DescribeLinkTarget::run(LinkTarget::page($binned->id))->page?->title)->toBe('Oud')
        ->and(DescribeLinkTarget::run(LinkTarget::page(missingId()))->page)->toBeNull()
        ->and(DescribeLinkTarget::run(linkTarget(['url' => 'https://elsewhere.example']))->page)->toBeNull();
});

it('gives the address a visitor opens, and none for a page he cannot open', function (): void {
    $live = Page::factory()->published()->at('/over-ons')->create();
    $draft = Page::factory()->at('/plannen')->create();
    $binned = Page::factory()->published()->at('/oud')->create();
    $binned->delete();

    expect(DescribeLinkTarget::run(LinkTarget::page($live->id))->href)->toBe('/over-ons')
        ->and(DescribeLinkTarget::run(linkTarget(['url' => '/over-ons']))->href)->toBe('/over-ons')
        ->and(DescribeLinkTarget::run(linkTarget(['url' => 'https://elsewhere.example/agenda']))->href)->toBe('https://elsewhere.example/agenda')
        ->and(DescribeLinkTarget::run(linkTarget(['email' => 'info@site.example', 'subject' => 'Lid worden']))->href)->toBe('mailto:info@site.example?subject=Lid%20worden')
        ->and(DescribeLinkTarget::run(LinkTarget::page($draft->id))->href)->toBeNull()
        ->and(DescribeLinkTarget::run(LinkTarget::page($binned->id))->href)->toBeNull()
        ->and(DescribeLinkTarget::run(LinkTarget::page(missingId()))->href)->toBeNull();
});

describe('a strip', function (): void {
    beforeEach(function (): void {
        useStripTypes();
    });

    it('lists the strips of the working copy of a page to choose from, with what a visitor finds of each', function (): void {
        $page = Page::factory()->published()->at('/lid-worden')
            ->withStrips([storedStrip('cards', ['kaarten' => [['titel' => 'Trainen']]], id: 'a'), storedStrip('hero', ['kop' => 'Welkom'], id: 'b')])
            ->withDraft([
                storedStrip('hero', ['kop' => 'Welkom'], id: 'b'),
                storedStrip('cards', ['kaarten' => [['titel' => 'Trainen']]], id: 'a'),
                storedStrip('cards', id: 'n'),
                storedStrip('cards', id: 'h', visible: false),
                storedStrip('oud', id: 'o'),
            ])
            ->create();

        expect(DescribeLinkTarget::run(LinkTarget::page($page->id))->strips)->toEqual([
            new LinkTargetStrip('b', 'Hero', 'Welkom', 'hero', StripPresence::Shown),
            new LinkTargetStrip('a', 'Kaarten', 'Trainen', 'cards', StripPresence::Shown),
            new LinkTargetStrip('n', 'Kaarten', null, 'cards-2', StripPresence::Draft),
            new LinkTargetStrip('h', 'Kaarten', null, 'cards-3', StripPresence::Hidden),
        ])
            ->and(DescribeLinkTarget::run(LinkTarget::strip($page->id, 'a'))->strips)->toHaveCount(4)
            ->and(DescribeLinkTarget::run(linkTarget(['url' => 'https://elsewhere.example']))->strips)->toBe([]);
    });

    it('describes an address with the anchor of a strip as that strip, and a bare anchor on the page being edited', function (): void {
        $page = Page::factory()->published()->at('/lid-worden')->withStrips([storedStrip('cards', id: 'a')])->create();

        expect(DescribeLinkTarget::run(linkTarget(['url' => '/lid-worden#cards']))->target)->toEqual(LinkTarget::strip($page->id, 'a'))
            ->and(DescribeLinkTarget::run(linkTarget(['url' => '#cards']), $page->id)->target)->toEqual(LinkTarget::strip($page->id, 'a'))
            ->and(DescribeLinkTarget::run(linkTarget(['url' => '#cards']))->target->kind)->toBe(LinkKind::Address);
    });

    it('describes a strip by its page, the strip, its standing and the address with its anchor', function (): void {
        $page = Page::factory()->published()->at('/lid-worden')
            ->withStrips([storedStrip('cards', id: 'a'), storedStrip('cards', id: 'h', visible: false)])
            ->create(['title' => 'Lid worden']);

        $shown = DescribeLinkTarget::run(LinkTarget::strip($page->id, 'a'));
        $hidden = DescribeLinkTarget::run(LinkTarget::strip($page->id, 'h'));
        $gone = DescribeLinkTarget::run(LinkTarget::strip($page->id, 'x'));

        expect($shown->page?->title)->toBe('Lid worden')
            ->and($shown->strip)->toEqual(new LinkTargetStrip('a', 'Kaarten', null, 'cards', StripPresence::Shown))
            ->and($shown->standing)->toBe(LinkStanding::Works)
            ->and($shown->href)->toBe('/lid-worden#cards')
            ->and($shown->defaults->newTab)->toBeFalse()
            ->and($hidden->strip?->presence)->toBe(StripPresence::Hidden)
            ->and($hidden->standing)->toBe(LinkStanding::Hidden)
            ->and($hidden->href)->toBeNull()
            ->and($gone->strip)->toBeNull()
            ->and($gone->standing)->toBe(LinkStanding::Gone);

        ResolveLink::run(LinkTarget::strip($page->id, 'h'));

        expect(DescribeLinkTarget::run(LinkTarget::strip($page->id, 'h'))->standing)->toBe(LinkStanding::Hidden);
    });
});

describe('a document', function (): void {
    it('describes it by its name, its extension, its size and its folder, with the lasting link a visitor opens in a new tab', function (): void {
        $folder = MediaFolder::factory()->create(['name' => 'Documenten']);
        $file = Media::factory()->document()->in($folder)->create(['name' => 'reglement', 'size' => 140_000]);

        $described = DescribeLinkTarget::run(LinkTarget::file($file->id));

        expect($described->file)->toEqual(new LinkTargetFile(id: $file->id, name: 'reglement', extension: 'pdf', size: 140_000, folder: 'Documenten'))
            ->and($described->href)->toBe("https://site.example/made-cms/file/{$file->ulid}/reglement")
            ->and($described->linkId)->toBeNull()
            ->and($described->defaults->newTab)->toBeTrue()
            ->and($described->standing)->toBe(LinkStanding::Works)
            ->and($described->page)->toBeNull();
    });

    it('describes the lasting link of a document as that document, as a link to it becomes', function (string $address): void {
        $file = Media::factory()->document()->create(['name' => 'reglement']);

        $described = DescribeLinkTarget::run(linkTarget(['url' => str_replace('{ulid}', $file->ulid, $address)]));

        expect($described->target)->toEqual(LinkTarget::file($file->id))
            ->and($described->file?->name)->toBe('reglement');
    })->with([
        'its path' => ['/made-cms/file/{ulid}/reglement'],
        'the whole address' => ['https://site.example/made-cms/file/{ulid}/reglement'],
        'without its name' => ['/made-cms/file/{ulid}'],
    ]);

    it('leaves the lasting link of a photo an address', function (): void {
        $photo = Media::factory()->create();

        expect(DescribeLinkTarget::run(linkTarget(['url' => MediaLink::url($photo->ulid, $photo->name)]))->target->kind)->toBe(LinkKind::Address);
    });

    it('says a document that left the library is gone, also once a link went to it', function (): void {
        recordMediaDisk();
        $file = Media::factory()->document()->create();
        Link::factory()->toFile($file)->create();
        $photo = Media::factory()->create();

        $file->delete();

        foreach ([LinkTarget::file($file->id), LinkTarget::file($photo->id)] as $target) {
            $described = DescribeLinkTarget::run($target);

            expect($described->standing)->toBe(LinkStanding::Gone)
                ->and($described->file)->toBeNull()
                ->and($described->href)->toBeNull();
        }
    });
});
