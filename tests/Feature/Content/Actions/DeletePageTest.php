<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\CreatePage;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\FindLinks;
use Made\CmsPackage\Content\Actions\FindPage;
use Made\CmsPackage\Content\Actions\FindPublishedPage;
use Made\CmsPackage\Content\Actions\FindRedirect;
use Made\CmsPackage\Content\Actions\ListPages;
use Made\CmsPackage\Content\Actions\SyncLinkUsage;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\NewPage;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Events\PageDeleted;
use Made\CmsPackage\Content\Exceptions\HomePageProtected;
use Made\CmsPackage\Content\Exceptions\PageHasArticles;
use Made\CmsPackage\Content\Exceptions\PageHasChildren;
use Made\CmsPackage\Content\Exceptions\RemovalDestinationRefused;
use Made\CmsPackage\Content\Models\Link as Destination;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Models\Route;
use Made\CmsPackage\Content\Strips\Fields\Link;
use Made\CmsPackage\Database\Factories\Content\PageFactory;

it('deletes the page and frees its address', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();

    DeletePage::run($page);

    expect(Page::query()->find($page->id))->toBeNull()
        ->and(Page::query()->withTrashed()->find($page->id)?->trashed())->toBeTrue()
        ->and(Route::query()->count())->toBe(0);
});

it('takes the planned publication of a deleted page away, so it never goes live from the bin or once restored', function (): void {
    $page = Page::factory()->published()->withDraft([])->at('/over-ons')->scheduledAt(now()->addDay())->create();

    DeletePage::run($page);

    $stored = Page::query()->withTrashed()->findOrFail($page->id);

    expect($stored->publish_at)->toBeNull()
        ->and($stored->scheduled_by)->toBeNull();
});

it('lets a new page take the address of a deleted page', function (): void {
    DeletePage::run(Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']));

    expect(CreatePage::run(new NewPage(title: 'Over ons', slug: null, parentId: null))->route?->path)->toBe('/over-ons');
});

it('hides a deleted page from visitors, editors and the tree', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();

    DeletePage::run($page);

    expect(FindPage::run(PagePath::fromString('/over-ons')))->toBeNull()
        ->and(FindPublishedPage::run(PagePath::fromString('/over-ons')))->toBeNull()
        ->and(ListPages::run()->isEmpty())->toBeTrue();
});

it('refuses a page with pages under it', function (): void {
    Event::fake([PageDeleted::class]);
    $about = Page::factory()->at('/over-ons')->create();
    Page::factory()->under($about)->at('/over-ons/team')->create();

    expect(fn () => DeletePage::run($about))->toThrow(PageHasChildren::class);

    expect($about->refresh()->trashed())->toBeFalse()
        ->and($about->route?->path)->toBe('/over-ons');
    Event::assertNotDispatched(PageDeleted::class);
});

it('deletes a page whose children are deleted already', function (): void {
    $about = Page::factory()->at('/over-ons')->create();
    Page::factory()->under($about)->trashed()->create();

    DeletePage::run($about);

    expect($about->refresh()->trashed())->toBeTrue();
});

it('keeps the home page', function (): void {
    $home = Page::factory()->at('/')->create();

    expect(fn () => DeletePage::run($home))->toThrow(HomePageProtected::class);
});

it('closes the gap among the siblings', function (): void {
    Page::factory()->atPosition(0)->at('/a')->create();
    $middle = Page::factory()->atPosition(1)->at('/b')->create();
    Page::factory()->atPosition(2)->at('/c')->create();

    DeletePage::run($middle);

    expect(Page::query()->roots()->inMenuOrder()->pluck('position')->all())->toBe([0, 1]);
});

it('keeps the strips of the deleted page', function (): void {
    $strips = [storedStrip(id: 'a')];
    $page = Page::factory()->withStrips($strips)->at('/over-ons')->create();

    DeletePage::run($page);

    expect(Page::query()->withTrashed()->findOrFail($page->id)->strips)->toBeStoredAs($strips);
});

it('leaves a link to the deleted page without a url', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();

    DeletePage::run($page);

    expect(Link::make('link')->render(['page' => $page->id], null, FindLinks::run([['page' => $page->id]])))->toBeNull();
});

it('dispatches an event with the page and the address it had', function (): void {
    Event::fake([PageDeleted::class]);
    $page = Page::factory()->at('/over-ons')->create();

    DeletePage::run($page);

    Event::assertDispatched(PageDeleted::class, fn (PageDeleted $event): bool => $event->page->is($page) && $event->path->value === '/over-ons');
});

/**
 * A published page with a page linking to it and a redirect sending its visitors to it.
 *
 * @return array{Page, Page, Destination}
 */
function pageWithReferences(): array
{
    useStripTypes();
    $location = Page::factory()->published()->at('/locatie')->withStrips([storedStrip('hero', ['kop' => 'Locatie'], id: 'l')])->create(['slug' => 'locatie']);
    $destination = Destination::factory()->toPage($location)->create();
    $contact = Page::factory()->published()->at('/contact')
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Route', 'link' => ['link' => $destination->id]]], id: 'a')])
        ->create(['slug' => 'contact']);
    SyncLinkUsage::run($contact);
    Redirect::factory()->at('/locatie-oud')->create(['link_id' => $destination->id]);

    return [$location, $contact, $destination];
}

it('leaves a redirect at the address it frees to the page chosen, by the editor who removed it', function (): void {
    $editor = Editor::factory()->create();
    $home = Page::factory()->published()->at('/')->create(['slug' => 'home']);
    $page = Page::factory()->published()->at('/locatie')->create(['slug' => 'locatie']);

    $removed = DeletePage::run($page, $home->id, $editor->id);

    $redirect = Redirect::query()->atPath(PagePath::fromString('/locatie'))->with('link')->sole();

    expect($redirect->origin)->toBe(RedirectOrigin::Deleted)
        ->and($redirect->from_page_id)->toBe($page->id)
        ->and($redirect->created_by)->toBe($editor->id)
        ->and($redirect->link?->page_id)->toBe($home->id)
        ->and($removed->forwarded)->toBeTrue()
        ->and($removed->path)->toEqual(PagePath::fromString('/locatie'))
        ->and($removed->destination?->is($home))->toBeTrue()
        ->and(FindRedirect::run(PagePath::fromString('/locatie'))?->page)->toEqual(PagePath::fromString('/'));
});

it('sends the links and the redirects to the page on to the page chosen, leaving its own strips', function (): void {
    [$location, $contact, $destination] = pageWithReferences();
    $home = Page::factory()->published()->at('/')->create(['slug' => 'home']);

    $removed = DeletePage::run($location, $home->id);

    $homeDestination = Destination::query()->withKey(LinkTarget::page($home->id)->key())->sole();

    expect($contact->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $homeDestination->id])
        ->and(Redirect::query()->atPath(PagePath::fromString('/locatie-oud'))->sole()->link_id)->toBe($homeDestination->id)
        ->and(Page::query()->withTrashed()->findOrFail($location->id)->strips[0]['values'])->toBe(['kop' => 'Locatie'])
        ->and($removed->moved->places)->toBe(1)
        ->and($removed->moved->redirects)->toBe(1)
        ->and(Destination::query()->whereKey($destination->id)->exists())->toBeTrue();
});

it('sends the links to the strips of the page on to the top of the page chosen, also when no link goes to the page itself', function (): void {
    useStripTypes();
    $location = Page::factory()->published()->at('/locatie')->withStrips([storedStrip('hero', id: 'l')])->create(['slug' => 'locatie']);
    $strip = Destination::factory()->toStrip($location, 'l')->create();
    $button = static fn (string $heading, int $to): array => storedStrip('hero', ['kop' => $heading, 'actie' => ['text' => 'Route', 'link' => ['link' => $to]]], id: 'a');
    $contact = Page::factory()->published()->at('/contact')->withStrips([$button('Contact', $strip->id)])->withDraft([$button('Nieuw', $strip->id)])->create(['slug' => 'contact']);
    SyncLinkUsage::run($contact);
    $home = Page::factory()->published()->at('/')->create(['slug' => 'home']);

    $removed = DeletePage::run($location, $home->id);

    $homeDestination = Destination::query()->withKey(LinkTarget::page($home->id)->key())->sole();

    expect($contact->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $homeDestination->id])
        ->and($contact->draft_strips[0]['values']['actie']['link'] ?? null)->toBe(['link' => $homeDestination->id])
        ->and($removed->moved->pages)->toBe(1)
        ->and($removed->moved->places)->toBe(1);
});

it('leaves no redirect for a page that was never published, but sends what points at it on', function (): void {
    [$location, $contact] = pageWithReferences();
    $location->forceFill(['status' => 'draft', 'published_at' => null])->save();
    $home = Page::factory()->published()->at('/')->create(['slug' => 'home']);

    $removed = DeletePage::run($location, $home->id);

    expect($removed->forwarded)->toBeFalse()
        ->and(Redirect::query()->atPath(PagePath::fromString('/locatie'))->exists())->toBeFalse()
        ->and($contact->refresh()->strips[0]['values']['actie']['link']['link'])->not->toBe(Destination::query()->where('page_id', $location->id)->value('id'));
});

it('leaves what points at the page alone without a destination', function (): void {
    [$location, $contact, $destination] = pageWithReferences();

    $removed = DeletePage::run($location);

    expect($removed->forwarded)->toBeFalse()
        ->and($removed->destination)->toBeNull()
        ->and($contact->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $destination->id])
        ->and(Redirect::query()->atPath(PagePath::fromString('/locatie-oud'))->sole()->link_id)->toBe($destination->id)
        ->and(Redirect::query()->atPath(PagePath::fromString('/locatie'))->exists())->toBeFalse();
});

it('accepts a hidden page as the destination', function (): void {
    $hidden = Page::factory()->published()->hidden()->at('/geheim')->create(['slug' => 'geheim']);
    $page = Page::factory()->published()->at('/locatie')->create(['slug' => 'locatie']);

    DeletePage::run($page, $hidden->id);

    expect(FindRedirect::run(PagePath::fromString('/locatie'))?->page)->toEqual(PagePath::fromString('/geheim'));
});

it('refuses a destination visitors cannot open and writes nothing', function (Closure $destination): void {
    [$location, $contact, $link] = pageWithReferences();

    expect(fn () => DeletePage::run($location, $destination($location)))->toThrow(RemovalDestinationRefused::class);

    expect(Page::query()->find($location->id))->not->toBeNull()
        ->and(Redirect::query()->count())->toBe(1)
        ->and($contact->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $link->id]);
})->with([
    'the page itself' => [fn (Page $page): int => $page->id],
    'a draft' => [fn (): int => Page::factory()->at('/concept')->create(['slug' => 'concept'])->id],
    'a page in the bin' => [fn (): int => Page::factory()->published()->create(['slug' => 'weg', 'deleted_at' => now()])->id],
    'a page that is not there' => [fn (): int => missingId()],
]);

it('keeps the overview page of a collection while articles hang under it, before it counts its pages', function (): void {
    Event::fake([PageDeleted::class]);
    $overview = newsOverview();
    Page::factory()->article($overview)->at('/nieuws/open-dag')->create();
    Page::factory()->under($overview)->at('/nieuws/archief')->create();

    expect(fn () => DeletePage::run($overview))->toThrow(PageHasArticles::class)
        ->and($overview->refresh()->trashed())->toBeFalse();
    Event::assertNotDispatched(PageDeleted::class);
});

it('leaves a redirect at the address of an article that stood on the site, also one taken off it', function (Closure $state): void {
    $overview = newsOverview();
    $article = $state(Page::factory()->article($overview)->at('/nieuws/open-dag'))->create(['slug' => 'open-dag']);

    $removed = DeletePage::run($article, $overview->id);

    expect($removed->forwarded)->toBeTrue()
        ->and(Redirect::query()->atPath(PagePath::fromString('/nieuws/open-dag'))->sole()->origin)->toBe(RedirectOrigin::Deleted)
        ->and(FindRedirect::run(PagePath::fromString('/nieuws/open-dag'))?->page)->toEqual(PagePath::fromString('/nieuws'));
})->with([
    'live' => [fn (PageFactory $factory): PageFactory => $factory->published()->datedAt(now()->subDay())],
    'taken off the site' => [fn (PageFactory $factory): PageFactory => $factory->datedAt(now()->subDay())],
]);

it('leaves no redirect at the address of an article that was never on the site', function (): void {
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);

    $removed = DeletePage::run($article, $overview->id);

    expect($removed->forwarded)->toBeFalse()
        ->and(Redirect::query()->count())->toBe(0);
});

it('leaves the places of the tree alone when it deletes an article', function (): void {
    $overview = newsOverview();
    $archive = Page::factory()->under($overview)->atPosition(3)->at('/nieuws/archief')->create(['slug' => 'archief']);
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);

    DeletePage::run($article);

    expect($archive->refresh()->position)->toBe(3);
});

it('deletes the overview page of a collection whose articles are deleted already', function (): void {
    $overview = newsOverview();
    Page::factory()->article($overview)->trashed()->create();

    DeletePage::run($overview);

    expect($overview->refresh()->trashed())->toBeTrue();
});
