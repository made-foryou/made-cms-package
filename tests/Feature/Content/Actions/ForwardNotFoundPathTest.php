<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\ForwardNotFoundPath;
use Made\CmsPackage\Content\Actions\SyncLinkUsage;
use Made\CmsPackage\Content\Data\ForwardChoice;
use Made\CmsPackage\Content\Data\ForwardedNotFoundPath;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\ReferringPage;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Events\RedirectCreated;
use Made\CmsPackage\Content\Events\RedirectUpdated;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    useStripTypes();
    config(['app.url' => 'https://ttvmerwestad.nl']);
    app()->instance(SitePrefixes::class, new SitePrefixes(['', 'nl']));
    $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00:00'));
    $this->joining = Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden']);
    $this->door = NotFoundPath::factory()->at('/lid-worden-oud')->create();
    $this->editor = Editor::factory()->create();
});

function deadLink(string $url): Link
{
    return Link::factory()->create(['target_key' => LinkTarget::from(['url' => $url])?->key(), 'url' => $url, 'new_tab' => false]);
}

/**
 * A page that links to a dead address with a button, in its published strips and, when asked, in its draft.
 */
function pageWithDeadLink(Link $link, string $title, bool $draft = false): Page
{
    $strips = [storedStrip('hero', ['actie' => ['text' => 'Aanmelden', 'link' => ['link' => $link->id]]], id: 'a')];
    $factory = Page::factory()->published()->withStrips($strips);
    $page = ($draft ? $factory->withDraft([storedStrip('hero', ['kop' => 'Nieuw', 'actie' => ['text' => 'Aanmelden', 'link' => ['link' => $link->id]]], id: 'a')]) : $factory)
        ->create(['title' => $title]);

    SyncLinkUsage::run($page);

    return $page;
}

function forwardDoor(NotFoundPath $door, string $to, RedirectType $type = RedirectType::Permanent, ?int $editorId = null): ForwardedNotFoundPath
{
    return ForwardNotFoundPath::run($door, new ForwardChoice(LinkTarget::from(['url' => $to]) ?? throw new LogicException('No address.'), $type), $editorId);
}

it('makes a redirect by hand from the dead door, so it leaves the list', function (): void {
    $forwarded = forwardDoor($this->door, '/lid-worden', editorId: $this->editor->id);

    expect($forwarded->redirect->route?->path)->toBe('/lid-worden-oud')
        ->and($forwarded->redirect->origin)->toBe(RedirectOrigin::Manual)
        ->and($forwarded->redirect->type)->toBe(RedirectType::Permanent)
        ->and($forwarded->redirect->created_by)->toBe($this->editor->id)
        ->and($forwarded->redirect->link?->page_id)->toBe($this->joining->id)
        ->and(NotFoundPath::query()->listed(CarbonImmutable::today()->subDays(29))->exists())->toBeFalse();
});

it('sends the links on the site and the redirects to the dead address along to the page, naming the pages', function (): void {
    $path = deadLink('/lid-worden-oud');
    $host = deadLink('https://www.ttvmerwestad.nl/lid-worden-oud');
    $times = pageWithDeadLink($path, 'Trainingstijden', draft: true);
    $home = pageWithDeadLink($host, 'Home');
    $chain = Redirect::factory()->at('/inschrijven')->state(['link_id' => $path->id])->create();
    Event::fake([RedirectCreated::class, RedirectUpdated::class]);

    $forwarded = forwardDoor($this->door, '/lid-worden');
    $page = $forwarded->redirect->link;

    expect(array_map(static fn (ReferringPage $each): string => $each->title, $forwarded->followed->pages ?? []))->toBe(['Home', 'Trainingstijden'])
        ->and($forwarded->followed?->redirects)->toBe(1)
        ->and($times->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $page?->id])
        ->and($times->draft_strips[0]['values']['actie']['link'] ?? null)->toBe(['link' => $page?->id])
        ->and($home->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $page?->id])
        ->and($chain->refresh()->link_id)->toBe($page?->id);

    Event::assertDispatchedTimes(RedirectCreated::class, 1);
    Event::assertDispatchedTimes(RedirectUpdated::class, 1);
});

it('counts a path through a permanent redirect to a page, and a temporary redirect, as a page', function (): void {
    Redirect::factory()->at('/aanmelden')->toPage($this->joining)->create();
    $times = pageWithDeadLink(deadLink('/lid-worden-oud'), 'Trainingstijden');

    $forwarded = forwardDoor($this->door, '/aanmelden', RedirectType::Temporary);

    expect($forwarded->redirect->link?->kind)->toBe(LinkKind::Page)
        ->and($forwarded->redirect->type)->toBe(RedirectType::Temporary)
        ->and($forwarded->followed?->pages)->toHaveCount(1)
        ->and($times->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $forwarded->redirect->link_id]);
});

it('only makes the redirect for an address elsewhere, a path without a page or a draft', function (string $to): void {
    Page::factory()->at('/jeugd')->create();
    $link = deadLink('/lid-worden-oud');
    $times = pageWithDeadLink($link, 'Trainingstijden');

    $forwarded = forwardDoor($this->door, $to);

    expect($forwarded->followed)->toBeNull()
        ->and($times->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $link->id]);
})->with(['https://www.nttb.nl/lid-worden', '/aanmelden', '/jeugd']);

it('leaves a link with a query, an anchor or the prefix of a route group as it is', function (string $url): void {
    $link = deadLink($url);
    $times = pageWithDeadLink($link, 'Trainingstijden');

    expect(forwardDoor($this->door, '/lid-worden')->followed?->pages)->toBe([])
        ->and($times->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $link->id]);
})->with(['/lid-worden-oud?bron=poster', '/lid-worden-oud#formulier', '/nl/lid-worden-oud']);

it('refuses a destination the check refuses, and leaves nothing behind', function (string $to, string $field): void {
    $times = pageWithDeadLink($link = deadLink('/lid-worden-oud'), 'Trainingstijden');
    Page::factory()->at('/lid-worden-oud')->create();

    expect(fn () => forwardDoor($this->door, $to))->toThrow(RedirectRefused::class)
        ->and(Redirect::query()->exists())->toBeFalse()
        ->and($times->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $link->id]);

    try {
        forwardDoor($this->door, $to);
    } catch (RedirectRefused $refusal) {
        expect($refusal->field())->toBe($field);
    }
})->with([
    'a page took the address' => ['/lid-worden', 'from'],
]);

it('refuses the address itself and an email', function (string $to): void {
    expect(fn () => forwardDoor($this->door, $to))->toThrow(RedirectRefused::class)
        ->and(Redirect::query()->exists())->toBeFalse();
})->with(['/lid-worden-oud', 'mailto:info@example.com']);
