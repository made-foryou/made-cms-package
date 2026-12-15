<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\DescribePageLinks;
use Made\CmsPackage\Content\Data\BrokenLink;
use Made\CmsPackage\Content\Data\IncomingRedirect;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PageLinkOverview;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    useStripTypes();
    config(['app.url' => 'https://ttvmerwestad.example']);
    $this->travelTo(CarbonImmutable::parse('2026-12-02 10:00:00'));
});

function linksPage(bool $draft = false): Page
{
    $strips = [storedStrip('hero', ['kop' => 'Competitie'], id: 'c'), storedStrip('hero', ['kop' => 'Teams'], id: 't')];
    $factory = Page::factory()->published()->at('/teams');

    return ($draft ? $factory->withStrips([])->withDraft($strips) : $factory->withStrips($strips))->create();
}

function addressTo(string $url, ?LinkCheckStatus $check = null, ?LinkProblem $problem = null): Link
{
    $factory = $check === null ? Link::factory() : Link::factory()->checked($check, $problem, failures: 2);

    return $factory->create(['url' => $url, 'target_key' => LinkTarget::from(['url' => $url])?->key()]);
}

function linkedFrom(Page $page, Link $link, string $strip = 'c', UsageVersion $version = UsageVersion::Published): void
{
    static $field = 0;
    LinkUsage::factory()->create(['page_id' => $page->id, 'link_id' => $link->id, 'strip_id' => $strip, 'version' => $version, 'field' => 'knoppen.k'.++$field.'.link']);
}

function describedLinks(Page $page): PageLinkOverview
{
    return DescribePageLinks::run($page->fresh() ?? $page);
}

it('counts the links to the site, the links elsewhere with their domains and the broken ones, each place once', function (): void {
    $page = linksPage();
    linkedFrom($page, Link::factory()->toPage(Page::factory()->published()->create())->create());
    linkedFrom($page, Link::factory()->toPage(Page::factory()->create())->create());
    linkedFrom($page, addressTo('/lid-worden?via=teams'));
    linkedFrom($page, addressTo('#uitslagen'));
    $nttb = addressTo('https://www.nttb.example/competitie');
    linkedFrom($page, $nttb);
    linkedFrom($page, $nttb, 't');
    linkedFrom($page, addressTo('https://dordrechtsport.example', LinkCheckStatus::CannotCheck, LinkProblem::Refused));
    linkedFrom($page, addressTo('/competitie-2024', LinkCheckStatus::Broken, LinkProblem::NotFound), 't');
    linkedFrom($page, Link::factory()->create(['kind' => LinkKind::Email, 'url' => null, 'email' => 'info@ttvmerwestad.example', 'target_key' => LinkTarget::from(['email' => 'info@ttvmerwestad.example'])?->key()]));

    $links = describedLinks($page);

    expect([$links->site, $links->elsewhere, $links->broken])->toBe([4, 3, 1])
        ->and($links->domains)->toBe(['nttb.example', 'dordrechtsport.example'])
        ->and($links->firstBroken)->toEqual(new BrokenLink('/competitie-2024', 'not_found'))
        ->and($links->hasLinks())->toBeTrue();
});

it('counts a link to a file as neither, since the files of the page have a card, and as broken once it is gone', function (): void {
    $page = linksPage();
    $file = Media::factory()->document()->create();
    linkedFrom($page, Link::factory()->toFile($file)->create());

    $links = describedLinks($page);
    $file->delete();
    $broken = describedLinks($page);

    expect([$links->site, $links->elsewhere, $links->broken])->toBe([0, 0, 0])
        ->and([$broken->site, $broken->elsewhere, $broken->broken])->toBe([0, 0, 1])
        ->and($broken->firstBroken)->toEqual(new BrokenLink('', 'file_gone'));
});

it('counts a link to an article as a link to the site, and as broken once the article is in the bin', function (): void {
    $page = linksPage();
    $article = Page::factory()->article(Page::factory()->published()->at('/nieuws')->create())->published()->at('/nieuws/open-dag')->create();
    linkedFrom($page, Link::factory()->toPage($article)->create());

    expect([describedLinks($page)->site, describedLinks($page)->broken])->toBe([1, 0]);

    $article->delete();

    expect([describedLinks($page)->site, describedLinks($page)->broken])->toBe([0, 1]);
});

it('counts a link to a strip as a link to the site, and as broken once the strip is hidden or gone', function (): void {
    $page = linksPage();
    $target = Page::factory()->published()->at('/lid-worden')->withStrips([storedStrip('cards', id: 'a'), storedStrip('cards', id: 'b', visible: false)])->create(['title' => 'Lid worden']);
    linkedFrom($page, Link::factory()->toStrip($target, 'a')->create(), 'c');

    expect([describedLinks($page)->site, describedLinks($page)->broken])->toBe([1, 0]);

    linkedFrom($page, Link::factory()->toStrip($target, 'b')->create(), 'c');
    linkedFrom($page, Link::factory()->toStrip($target, 'x')->create(), 't');
    $links = describedLinks($page);

    expect([$links->site, $links->broken])->toBe([1, 2])
        ->and($links->firstBroken)->toEqual(new BrokenLink('Lid worden', 'strip_hidden'));

    $target->forceDelete();

    expect(describedLinks($page)->firstBroken)->toEqual(new BrokenLink('', 'gone'));
});

it('names a strip that left its page as gone from that page', function (): void {
    $page = linksPage();
    $target = Page::factory()->published()->at('/lid-worden')->withStrips([])->create(['title' => 'Lid worden']);
    linkedFrom($page, Link::factory()->toStrip($target, 'x')->create());

    expect(describedLinks($page)->firstBroken)->toEqual(new BrokenLink('Lid worden', 'strip_gone'));
});

it('names the first broken link in the order of the page, also a page in the bin or gone', function (): void {
    $page = linksPage();
    linkedFrom($page, Link::factory()->create(['kind' => LinkKind::Page, 'url' => null, 'page_id' => null, 'target_key' => LinkTarget::page(999_999)->key()]), 't');
    linkedFrom($page, Link::factory()->toPage(Page::factory()->published()->create(['title' => 'Jeugd', 'deleted_at' => now()]))->create(), 'c');

    $links = describedLinks($page);

    expect($links->broken)->toBe(2)
        ->and($links->firstBroken)->toEqual(new BrokenLink('Jeugd', 'in_bin'));
});

it('reads the working copy: the draft while there is one', function (): void {
    $page = linksPage(draft: true);
    linkedFrom($page, addressTo('https://nttb.example'), version: UsageVersion::Published);
    linkedFrom($page, addressTo('https://dordrechtsport.example'), version: UsageVersion::Draft);

    expect(describedLinks($page)->domains)->toBe(['dordrechtsport.example']);
});

it('has nothing to say of a page without links', function (): void {
    $links = describedLinks(linksPage());

    expect($links->hasLinks())->toBeFalse()
        ->and([$links->site, $links->elsewhere, $links->broken, $links->domains, $links->firstBroken, $links->redirects])->toBe([0, 0, 0, [], null, []]);
});

it('lists the redirects that send their visitors here with their use in 30 days, the most used first', function (): void {
    $page = linksPage();
    Redirect::factory()->at('/teams-overzicht')->toPage($page)->create();
    Redirect::factory()->at('/elftallen')->toPage($page)->create();
    Redirect::factory()->at('/elders')->toUrl('https://nttb.example')->create();
    AddressHit::factory()->at('/teams-overzicht')->outcome(HitOutcome::Redirected)->daysAgo(2)->from(VisitSource::Google, '')->hits(2)->create();
    AddressHit::factory()->at('/teams-overzicht', 'en')->outcome(HitOutcome::Redirected)->daysAgo(29)->from(VisitSource::Direct, '')->hits(1)->create();
    AddressHit::factory()->at('/teams-overzicht')->outcome(HitOutcome::Redirected)->daysAgo(30)->from(VisitSource::Direct, '')->hits(9)->create();
    AddressHit::factory()->at('/elftallen')->outcome(HitOutcome::NotFound)->daysAgo(1)->from(VisitSource::Direct, '')->hits(4)->create();

    $links = describedLinks($page);

    expect($links->redirects)->toEqual([
        new IncomingRedirect(PagePath::fromString('/teams-overzicht'), 3),
        new IncomingRedirect(PagePath::fromString('/elftallen'), 0),
    ])->and($links->uses())->toBe(3);
});

it('reads its links, the redirects and their use in a fixed number of queries', function (int $count): void {
    $page = linksPage();

    for ($i = 0; $i < $count; $i++) {
        linkedFrom($page, addressTo('https://site-'.$i.'.example'));
    }

    Redirect::factory()->at('/teams-overzicht')->toPage($page)->create();
    $page = Page::query()->with('linkPlaces')->findOrFail($page->id);

    DB::enableQueryLog();
    $links = DescribePageLinks::run($page);

    expect(DB::getQueryLog())->toHaveCount(4)
        ->and($links->elsewhere)->toBe($count);
})->with([3, 30]);
