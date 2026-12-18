<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\ReplaceLinkDestination;
use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Actions\SyncLinkUsage;
use Made\CmsPackage\Content\Actions\SyncMediaUsage;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\ReplacedLinkDestination;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Events\RedirectUpdated;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    useStripTypes();
});

/**
 * A page that links to a destination with a button, synced so the places of its links are known.
 *
 * @param  array<string, mixed>  $attributes
 */
function pageLinkingTo(Link $link, array $attributes = []): Page
{
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Route', 'link' => ['link' => $link->id]]], id: 'a')])
        ->create($attributes);

    SyncLinkUsage::run($page);

    return $page;
}

/**
 * @return array{Link, Link}
 */
function destinationsToReplace(): array
{
    $gone = Page::factory()->published()->at('/locatie')->create();
    $home = Page::factory()->published()->at('/')->create();

    return [Link::factory()->toPage($gone)->create()->refresh(), Link::factory()->toPage($home)->create()->refresh()];
}

it('sends the links of both versions of every page that holds a destination to another, without moving who changed it', function (): void {
    [$from, $to] = destinationsToReplace();
    $editor = Editor::factory()->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Route', 'link' => ['link' => $from->id]]], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Nieuw', 'actie' => ['text' => 'Route', 'link' => ['link' => $from->id]]], id: 'a')])
        ->create(['updated_by' => $editor->id, 'updated_at' => '2026-11-01 10:00:00']);
    SyncLinkUsage::run($page);

    $replaced = ReplaceLinkDestination::run([$from], $to);

    $page->refresh();

    expect($replaced)->toEqual(new ReplacedLinkDestination(pages: 1, places: 1, redirects: 0))
        ->and($page->strips[0]['values']['actie']['link'])->toBe(['link' => $to->id])
        ->and($page->draft_strips[0]['values']['actie']['link'])->toBe(['link' => $to->id])
        ->and($page->updated_by)->toBe($editor->id)
        ->and($page->updated_at?->toDateTimeString())->toBe('2026-11-01 10:00:00')
        ->and(LinkUsage::query()->ofLink($from)->exists())->toBeFalse()
        ->and(LinkUsage::query()->ofLink($to)->count())->toBe(2);
});

it('makes no draft for a page without one', function (): void {
    [$from, $to] = destinationsToReplace();
    $page = pageLinkingTo($from);

    ReplaceLinkDestination::run([$from], $to);

    expect($page->refresh()->draft_strips)->toBeNull()
        ->and($page->draft_started_at)->toBeNull();
});

it('lets a draft fall away that changed nothing but the link, with the places of its files', function (): void {
    [$from, $to] = destinationsToReplace();
    $photo = Media::factory()->create();
    $values = static fn (Link $link): array => ['actie' => ['text' => 'Route', 'link' => ['link' => $link->id]], 'foto' => $photo->id];
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', $values($from), id: 'a')])
        ->withDraft([storedStrip('hero', $values($to), id: 'a')])
        ->draftSince(CarbonImmutable::parse('2026-11-20 09:00:00'))
        ->create();
    SyncLinkUsage::run($page);
    SyncMediaUsage::run($page);

    ReplaceLinkDestination::run([$from], $to);

    expect($page->refresh()->draft_strips)->toBeNull()
        ->and($page->draft_started_at)->toBeNull()
        ->and(MediaUsage::query()->where('page_id', $page->id)->pluck('version')->all())->toBe([UsageVersion::Published]);
});

it('also sends the links of a page in the bin on, but never those of a page it leaves out', function (): void {
    [$from, $to] = destinationsToReplace();
    $binned = pageLinkingTo($from, ['deleted_at' => now()]);
    $left = pageLinkingTo($from);

    ReplaceLinkDestination::run([$from], $to, except: [$left->id]);

    expect(Page::query()->withTrashed()->find($binned->id)?->strips[0]['values']['actie']['link'])->toBe(['link' => $to->id])
        ->and($left->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $from->id]);
});

it('sends the redirects to the destination on, and keeps the destination itself', function (): void {
    Event::fake([RedirectUpdated::class]);
    [$from, $to] = destinationsToReplace();
    $first = Redirect::factory()->at('/locatie-oud')->create(['link_id' => $from->id]);
    $second = Redirect::factory()->at('/route')->create(['link_id' => $from->id]);

    $replaced = ReplaceLinkDestination::run([$from], $to);

    expect($replaced->redirects)->toBe(2)
        ->and($first->refresh()->link_id)->toBe($to->id)
        ->and($second->refresh()->link_id)->toBe($to->id)
        ->and(Link::query()->whereKey($from->id)->exists())->toBeTrue();

    Event::assertDispatchedTimes(RedirectUpdated::class, 2);
});

it('leaves a redirect that would lead back to its own address at the destination it had, and names it', function (): void {
    config(['app.url' => 'https://site.example']);
    $from = Link::factory()->create(['url' => 'https://old.example.org'])->refresh();
    $loop = Redirect::factory()->at('/nieuw')->create(['link_id' => $from->id]);
    $other = Redirect::factory()->at('/oud')->create(['link_id' => $from->id]);
    $to = ResolveLink::run(LinkTarget::from(['url' => '/nieuw']));

    $replaced = ReplaceLinkDestination::run([$from], $to);

    expect($replaced->redirects)->toBe(1)
        ->and($replaced->keptRedirects)->toBe(['/nieuw'])
        ->and($loop->refresh()->link_id)->toBe($from->id)
        ->and($other->refresh()->link_id)->toBe($to->id);
});

it('leaves every redirect at the destination it had when the other one is no page or address', function (): void {
    $from = Link::factory()->create(['url' => 'https://old.example.org'])->refresh();
    Redirect::factory()->at('/route')->create(['link_id' => $from->id]);
    Redirect::factory()->at('/contact-oud')->create(['link_id' => $from->id]);
    $to = ResolveLink::run(LinkTarget::from(['email' => 'info@example.org']));

    $replaced = ReplaceLinkDestination::run([$from], $to);

    expect($replaced->redirects)->toBe(0)
        ->and($replaced->keptRedirects)->toBe(['/route', '/contact-oud'])
        ->and(Redirect::query()->where('link_id', $from->id)->count())->toBe(2);
});

it('changes nothing when a destination replaces itself', function (): void {
    [$from] = destinationsToReplace();
    pageLinkingTo($from);

    expect(ReplaceLinkDestination::run([$from], $from))->toEqual(new ReplacedLinkDestination(pages: 0, places: 0, redirects: 0));
});

it('sends a link in a text on', function (): void {
    [$from, $to] = destinationsToReplace();
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['tekst' => "<p>De <a data-cms-link=\"{$from->id}\">route</a></p>"], id: 'a')])->create();
    SyncLinkUsage::run($page);

    expect(ReplaceLinkDestination::run([$from], $to))->toEqual(new ReplacedLinkDestination(pages: 1, places: 1, redirects: 0))
        ->and($page->refresh()->strips[0]['values']['tekst'])->toBe("<p>De <a data-cms-link=\"{$to->id}\">route</a></p>")
        ->and(LinkUsage::query()->ofLink($to)->sole()->field)->toBe("tekst.{$to->id}.1");
});

it('sends the places of several destinations to another at once, counting each place once', function (): void {
    [$from, $to] = destinationsToReplace();
    $strip = Link::factory()->toStrip(Page::query()->findOrFail($from->page_id), 'l')->create()->refresh();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Route', 'link' => ['link' => $from->id]], 'knoppen' => [['id' => 'k1', 'tekst' => 'Kom', 'gaat_naar' => ['link' => $strip->id]]]], id: 'a')])
        ->create();
    SyncLinkUsage::run($page);

    $replaced = ReplaceLinkDestination::run([$from, $strip], $to);

    expect($page->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $to->id])
        ->and($page->strips[0]['values']['knoppen'][0]['gaat_naar'])->toBe(['link' => $to->id])
        ->and($replaced)->toEqual(new ReplacedLinkDestination(pages: 1, places: 2, redirects: 0))
        ->and(ReplaceLinkDestination::run([], $to))->toEqual(new ReplacedLinkDestination(pages: 0, places: 0, redirects: 0));
});
