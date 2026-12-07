<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\UpdatePage;
use Made\CmsPackage\Content\Data\ForwardedAddress;
use Made\CmsPackage\Content\Data\PageChanges;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageTagChoice;
use Made\CmsPackage\Content\Data\PageTypeChoice;
use Made\CmsPackage\Content\Data\ScheduleChoice;
use Made\CmsPackage\Content\Data\UpdatedPage;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Events\PageUpdated;
use Made\CmsPackage\Content\Events\PageVisibilityChanged;
use Made\CmsPackage\Content\Events\PublicationScheduled;
use Made\CmsPackage\Content\Exceptions\ArticleNotInTree;
use Made\CmsPackage\Content\Exceptions\CircularPageMove;
use Made\CmsPackage\Content\Exceptions\HomePageProtected;
use Made\CmsPackage\Content\Exceptions\InvalidPageSlug;
use Made\CmsPackage\Content\Exceptions\OverviewPageTaken;
use Made\CmsPackage\Content\Exceptions\PageHasArticles;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\PublicationMomentPassed;
use Made\CmsPackage\Content\Exceptions\TagNameTooLong;
use Made\CmsPackage\Content\Exceptions\UnknownPageType;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Models\Route;
use Made\CmsPackage\Content\Models\Tag;
use Made\CmsPackage\Tests\Fixtures\PageTypes\InlinePageType;

it('changes the title and the menu flag without touching the address', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);

    UpdatePage::run($page, new PageChanges(title: ' Wie we zijn ', slug: 'over-ons', parentId: null, inMenu: false));

    expect($page->refresh()->title)->toBe('Wie we zijn')
        ->and($page->in_menu)->toBeFalse()
        ->and($page->route?->path)->toBe('/over-ons');
});

it('changes the slug and rewrites the addresses of the page and the pages under it', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create(['slug' => 'team']);

    UpdatePage::run($about, new PageChanges(title: 'Vereniging', slug: 'vereniging', parentId: null, inMenu: true));

    expect($about->refresh()->slug)->toBe('vereniging')
        ->and($about->route?->path)->toBe('/vereniging')
        ->and($team->refresh()->route?->path)->toBe('/vereniging/team');
});

it('takes the addresses of redirects for the page and the pages under it', function (): void {
    $teams = Page::factory()->at('/teams')->create(['slug' => 'teams']);
    $youth = Page::factory()->under($teams)->at('/teams/jeugd')->create(['slug' => 'jeugd']);
    Page::factory()->under($youth)->at('/teams/jeugd/onder-12')->create(['slug' => 'onder-12']);
    Redirect::factory()->at('/clubs')->toUrl('https://www.nttb.nl')->create();
    Redirect::factory()->at('/clubs/jeugd/onder-12')->toUrl('https://www.nttb.nl/jeugd')->create();
    $elsewhere = Redirect::factory()->at('/teams-oud')->toPage($teams)->create();

    UpdatePage::run($teams, new PageChanges(title: 'Clubs', slug: 'clubs', parentId: null, inMenu: true));

    expect(Route::query()->ofPages()->orderBy('path')->pluck('path')->all())->toBe(['/clubs', '/clubs/jeugd', '/clubs/jeugd/onder-12'])
        ->and(Redirect::query()->get()->modelKeys())->toBe([$elsewhere->id]);
});

it('leaves a redirect at the addresses the page and the pages under it left, by the editor who changed it', function (): void {
    $editor = Editor::factory()->create();
    $teams = Page::factory()->published()->at('/teams-overzicht')->create(['slug' => 'teams-overzicht']);
    $first = Page::factory()->published()->under($teams)->at('/teams-overzicht/merwestad-1')->create(['slug' => 'merwestad-1']);

    $updated = UpdatePage::run($teams, new PageChanges(title: 'Teams', slug: 'teams', parentId: null, inMenu: true, editorId: $editor->id));

    expect($updated->page->is($teams))->toBeTrue()
        ->and($updated->forwarded)->toEqual([
            new ForwardedAddress($teams->id, PagePath::fromString('/teams-overzicht'), PagePath::fromString('/teams')),
            new ForwardedAddress($first->id, PagePath::fromString('/teams-overzicht/merwestad-1'), PagePath::fromString('/teams/merwestad-1')),
        ])
        ->and(Redirect::query()->atPath(PagePath::fromString('/teams-overzicht'))->first()?->origin)->toBe(RedirectOrigin::Moved)
        ->and(Redirect::query()->atPath(PagePath::fromString('/teams-overzicht'))->first()?->created_by)->toBe($editor->id);
});

it('leaves a redirect when the page moves under another parent', function (): void {
    $about = Page::factory()->atPosition(0)->at('/over-ons')->create(['slug' => 'over-ons']);
    $club = Page::factory()->atPosition(1)->at('/vereniging')->create(['slug' => 'vereniging']);
    $team = Page::factory()->published()->under($about)->at('/over-ons/team')->create(['slug' => 'team']);

    UpdatePage::run($team, new PageChanges(title: 'Team', slug: 'team', parentId: $club->id, inMenu: true));

    expect(Redirect::query()->atPath(PagePath::fromString('/over-ons/team'))->with('link')->first()?->link?->page_id)->toBe($team->id);
});

it('leaves no redirect when the address stays', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);

    $updated = UpdatePage::run($page, new PageChanges(title: 'Wie we zijn', slug: 'over-ons', parentId: null, inMenu: false));

    expect($updated->forwarded)->toBe([])
        ->and(Redirect::query()->count())->toBe(0);
});

it('takes the redirect back when the page returns to an address it left, and forwards the one it leaves', function (): void {
    $page = Page::factory()->published()->at('/teams-overzicht')->create(['slug' => 'teams-overzicht']);

    UpdatePage::run($page, new PageChanges(title: 'Teams', slug: 'teams', parentId: null, inMenu: true));
    UpdatePage::run($page->refresh(), new PageChanges(title: 'Teams', slug: 'teams-overzicht', parentId: null, inMenu: true));

    expect($page->refresh()->route?->path)->toBe('/teams-overzicht')
        ->and(Redirect::query()->with('route')->get()->map(static fn (Redirect $redirect): ?string => $redirect->route?->path)->all())->toBe(['/teams']);
});

it('leaves no redirect behind when the new address is taken', function (): void {
    Page::factory()->at('/contact')->create(['slug' => 'contact']);
    $page = Page::factory()->published()->at('/over-ons')->create(['slug' => 'over-ons']);

    expect(fn (): UpdatedPage => UpdatePage::run($page, new PageChanges(title: 'Contact', slug: 'contact', parentId: null, inMenu: true)))->toThrow(PagePathTaken::class)
        ->and(Redirect::query()->count())->toBe(0);
});

it('leaves the redirects alone when an address under the page would be too long', function (): void {
    $top = Page::factory()->at('/a')->create(['slug' => 'a']);
    $middle = Page::factory()->under($top)->at('/a/'.str_repeat('b', 120))->create(['slug' => str_repeat('b', 120)]);
    Page::factory()->under($middle)->at('/a/'.str_repeat('b', 120).'/'.str_repeat('c', 120))->create(['slug' => str_repeat('c', 120)]);
    Redirect::factory()->at('/aaaaaaaaaaaaaa')->toUrl('https://www.nttb.nl')->create();

    expect(fn (): UpdatedPage => UpdatePage::run($top, new PageChanges(title: 'A', slug: 'aaaaaaaaaaaaaa', parentId: null, inMenu: true)))->toThrow(PagePathTooLong::class)
        ->and(Redirect::query()->count())->toBe(1);
});

it('moves the page under another parent, last among its new siblings', function (): void {
    $about = Page::factory()->atPosition(0)->at('/over-ons')->create(['slug' => 'over-ons']);
    $club = Page::factory()->atPosition(1)->at('/vereniging')->create(['slug' => 'vereniging']);
    Page::factory()->under($club)->at('/vereniging/bestuur')->create(['slug' => 'bestuur']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create(['slug' => 'team']);

    UpdatePage::run($team, new PageChanges(title: 'Team', slug: 'team', parentId: $club->id, inMenu: true));

    expect($team->refresh()->parent_id)->toBe($club->id)
        ->and($team->position)->toBe(1)
        ->and($team->route?->path)->toBe('/vereniging/team');
});

it('moves the page and changes its slug at once', function (): void {
    $about = Page::factory()->atPosition(0)->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create(['slug' => 'team']);

    UpdatePage::run($team, new PageChanges(title: 'Ons team', slug: 'ons-team', parentId: null, inMenu: true));

    expect($team->refresh()->route?->path)->toBe('/ons-team');
});

it('derives the slug from the title when the slug is cleared', function (): void {
    $page = Page::factory()->at('/oud')->create(['slug' => 'oud']);

    UpdatePage::run($page, new PageChanges(title: 'Nieuwe naam', slug: '', parentId: null, inMenu: true));

    expect($page->refresh()->route?->path)->toBe('/nieuwe-naam');
});

it('refuses a slug with nothing left', function (): void {
    $page = Page::factory()->at('/oud')->create(['slug' => 'oud']);

    expect(fn (): UpdatedPage => UpdatePage::run($page, new PageChanges(title: '???', slug: null, parentId: null, inMenu: true)))
        ->toThrow(InvalidPageSlug::class);
});

it('refuses a slug whose address is taken and changes nothing', function (): void {
    Page::factory()->at('/contact')->create(['slug' => 'contact']);
    $page = Page::factory()->at('/oud')->create(['title' => 'Oud', 'slug' => 'oud']);

    expect(fn (): UpdatedPage => UpdatePage::run($page, new PageChanges(title: 'Nieuw', slug: 'contact', parentId: null, inMenu: true)))
        ->toThrow(PagePathTaken::class);

    expect($page->refresh()->title)->toBe('Oud')
        ->and($page->route?->path)->toBe('/oud');
});

it('allows a slug that a page under another parent uses', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    Page::factory()->under($about)->at('/over-ons/team')->create(['slug' => 'team']);
    $page = Page::factory()->at('/oud')->create(['slug' => 'oud']);

    UpdatePage::run($page, new PageChanges(title: 'Team', slug: 'team', parentId: null, inMenu: true));

    expect($page->refresh()->route?->path)->toBe('/team');
});

it('refuses a parent under the page itself', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create(['slug' => 'team']);

    expect(fn (): UpdatedPage => UpdatePage::run($about, new PageChanges(title: 'Over ons', slug: 'over-ons', parentId: $team->id, inMenu: true)))
        ->toThrow(CircularPageMove::class);
});

it('keeps the address of the home page', function (): void {
    $home = Page::factory()->at('/')->create(['slug' => 'home']);

    expect(fn (): UpdatedPage => UpdatePage::run($home, new PageChanges(title: 'Home', slug: 'start', parentId: null, inMenu: true)))
        ->toThrow(HomePageProtected::class);
});

it('changes the title of the home page', function (): void {
    $home = Page::factory()->at('/')->create(['title' => 'Home', 'slug' => 'home']);

    UpdatePage::run($home, new PageChanges(title: 'Welkom', slug: 'home', parentId: null, inMenu: true));

    expect($home->refresh()->title)->toBe('Welkom')
        ->and($home->route?->path)->toBe('/');
});

it('does nothing when nothing changes', function (): void {
    Event::fake([PageUpdated::class]);
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);

    UpdatePage::run($page, new PageChanges(title: 'Over ons', slug: 'over-ons', parentId: null, inMenu: true));

    Event::assertNotDispatched(PageUpdated::class);
});

it('keeps the status and the strips', function (): void {
    $strips = [storedStrip(id: 'a')];
    $page = Page::factory()->published()->withStrips($strips)->at('/over-ons')->create(['slug' => 'over-ons']);

    UpdatePage::run($page, new PageChanges(title: 'Anders', slug: 'anders', parentId: null, inMenu: true));

    expect($page->refresh()->status)->toBe(PageStatus::Published)
        ->and($page->strips)->toBeStoredAs($strips)
        ->and($page->draft_strips)->toBeNull();
});

it('dispatches an event with the old and the new address', function (): void {
    Event::fake([PageUpdated::class]);
    $page = Page::factory()->at('/oud')->create(['slug' => 'oud']);

    UpdatePage::run($page, new PageChanges(title: 'Nieuw', slug: 'nieuw', parentId: null, inMenu: true));

    Event::assertDispatched(PageUpdated::class, fn (PageUpdated $event): bool => $event->page->is($page)
        && $event->from->value === '/oud'
        && $event->to->value === '/nieuw');
});

it('hides the page from visitors together with the other changes', function (): void {
    Event::fake([PageUpdated::class, PageVisibilityChanged::class]);
    $page = Page::factory()->published()->at('/privacy')->create(['title' => 'Privacy', 'slug' => 'privacy']);

    UpdatePage::run($page, new PageChanges(title: 'Privacyverklaring', slug: 'privacy', parentId: null, inMenu: false, hidden: true));

    expect($page->refresh()->title)->toBe('Privacyverklaring')
        ->and($page->in_menu)->toBeFalse()
        ->and($page->hidden)->toBeTrue();
    Event::assertDispatchedTimes(PageUpdated::class, 1);
    Event::assertDispatchedTimes(PageVisibilityChanged::class, 1);
});

it('only tells that visitors see the page again when nothing else changed', function (): void {
    Event::fake([PageUpdated::class, PageVisibilityChanged::class]);
    $page = Page::factory()->hidden()->at('/privacy')->create(['title' => 'Privacy', 'slug' => 'privacy']);

    UpdatePage::run($page, new PageChanges(title: 'Privacy', slug: 'privacy', parentId: null, inMenu: true, hidden: false));

    expect($page->refresh()->hidden)->toBeFalse();
    Event::assertNotDispatched(PageUpdated::class);
    Event::assertDispatchedTimes(PageVisibilityChanged::class, 1);
});

it('keeps whether visitors see the page when the changes leave it out', function (): void {
    Event::fake([PageVisibilityChanged::class]);
    $page = Page::factory()->hidden()->at('/privacy')->create(['title' => 'Privacy', 'slug' => 'privacy']);

    UpdatePage::run($page, new PageChanges(title: 'Privacyverklaring', slug: 'privacy', parentId: null, inMenu: true));

    expect($page->refresh()->title)->toBe('Privacyverklaring')
        ->and($page->hidden)->toBeTrue();
    Event::assertNotDispatched(PageVisibilityChanged::class);
});

it('changes nothing of the home page when it is asked to hide it', function (): void {
    $home = Page::factory()->at('/')->create(['title' => 'Home', 'slug' => 'home']);

    expect(fn (): UpdatedPage => UpdatePage::run($home, new PageChanges(title: 'Welkom', slug: 'home', parentId: null, inMenu: true, hidden: true)))
        ->toThrow(HomePageProtected::class);
    expect($home->refresh()->title)->toBe('Home')
        ->and($home->hidden)->toBeFalse();
});

it('refuses a slug that makes the address of a page under it too long and changes nothing', function (): void {
    Event::fake([PageUpdated::class]);
    $page = Page::factory()->at('/'.str_repeat('p', 10))->create(['title' => 'Pagina', 'slug' => str_repeat('p', 10)]);
    $child = Page::factory()->under($page)->at('/'.str_repeat('p', 10).'/'.str_repeat('c', 120))->create(['slug' => str_repeat('c', 120)]);
    $grandchild = Page::factory()->under($child)->at('/'.str_repeat('p', 10).'/'.str_repeat('c', 120).'/'.str_repeat('g', 120))->create(['slug' => str_repeat('g', 120)]);

    // The grandchild is 253 characters now; a slug of 13 makes it 256.
    expect(fn (): UpdatedPage => UpdatePage::run($page, new PageChanges(title: 'Langer', slug: str_repeat('p', 13), parentId: null, inMenu: true)))
        ->toThrow(PagePathTooLong::class);

    $stored = Page::query()->with('route')->findOrFail($page->id);

    expect($stored->title)->toBe('Pagina')
        ->and($stored->slug)->toBe(str_repeat('p', 10))
        ->and($stored->route?->path)->toBe('/'.str_repeat('p', 10))
        ->and($child->refresh()->route?->path)->toBe('/'.str_repeat('p', 10).'/'.str_repeat('c', 120))
        ->and($grandchild->refresh()->route?->path)->toBe('/'.str_repeat('p', 10).'/'.str_repeat('c', 120).'/'.str_repeat('g', 120));
    Event::assertNotDispatched(PageUpdated::class);
});

it('refuses an address another request stores at the same moment, as a taken address', function (): void {
    Event::fake([PageUpdated::class]);
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    claimAddressFirst();

    expect(fn (): UpdatedPage => UpdatePage::run($page, new PageChanges(title: 'Vereniging', slug: 'vereniging', parentId: null, inMenu: true)))
        ->toThrow(PagePathTaken::class, 'There is already a page at [/vereniging].');

    $stored = Page::query()->with('route')->findOrFail($page->id);

    expect($stored->title)->toBe('Over ons')
        ->and($stored->route?->path)->toBe('/over-ons');
    Event::assertNotDispatched(PageUpdated::class);
});

it('refuses a parent that went under the page at the same moment', function (): void {
    Event::fake([PageUpdated::class]);
    $a = Page::factory()->atPosition(0)->at('/a')->create(['title' => 'A', 'slug' => 'a']);
    $b = Page::factory()->atPosition(1)->at('/b')->create(['slug' => 'b']);
    // Another request hangs B under A after this one found B, and commits before this one starts writing.
    $competing = true;
    DB::connection()->beforeStartingTransaction(static function () use (&$competing, $a, $b): void {
        if ($competing) {
            $competing = false;
            DB::table('cms_pages')->where('id', $b->id)->update(['parent_id' => $a->id]);
        }
    });

    expect(fn (): UpdatedPage => UpdatePage::run($a, new PageChanges(title: 'A', slug: 'a', parentId: $b->id, inMenu: true)))
        ->toThrow(CircularPageMove::class);

    expect(Page::query()->findOrFail($a->id)->parent_id)->toBeNull();
    Event::assertNotDispatched(PageUpdated::class);
});

it('notes the editor who changes the page', function (): void {
    $editor = Editor::factory()->create();
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);

    UpdatePage::run($page, new PageChanges(title: 'Wie we zijn', slug: 'over-ons', parentId: null, inMenu: true, editorId: $editor->id));

    expect($page->refresh()->updated_by)->toBe($editor->id);
});

it('notes the editor who only hides the page', function (): void {
    $editor = Editor::factory()->create();
    $page = Page::factory()->published()->at('/privacy')->create(['title' => 'Privacy', 'slug' => 'privacy']);

    UpdatePage::run($page, new PageChanges(title: 'Privacy', slug: 'privacy', parentId: null, inMenu: true, hidden: true, editorId: $editor->id));

    expect($page->refresh()->updated_by)->toBe($editor->id);
});

it('leaves who changed the page last when nothing changes', function (): void {
    $before = Editor::factory()->create();
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons', 'updated_by' => $before->id]);

    UpdatePage::run($page, new PageChanges(title: 'Over ons', slug: 'over-ons', parentId: null, inMenu: true, editorId: Editor::factory()->create()->id));

    expect($page->refresh()->updated_by)->toBe($before->id);
});

it('changes the type of a page and keeps every strip on it', function (): void {
    useStripTypes();
    usePageTypesWith(new InlinePageType('team', ['hero']));
    $strips = [storedStrip('hero', id: 'a'), storedStrip('cards', id: 'b')];
    $page = Page::factory()->at('/teams')->withDraft($strips)->create(['slug' => 'teams']);
    Event::fake([PageUpdated::class]);

    UpdatePage::run($page, new PageChanges(title: $page->title, slug: 'teams', parentId: null, inMenu: true, type: new PageTypeChoice('team')));

    $stored = Page::query()->findOrFail($page->id);

    expect($stored->type)->toBe('team')
        ->and(array_column($stored->draft_strips ?? [], 'id'))->toBe(['a', 'b']);
    Event::assertDispatched(PageUpdated::class);
});

it('makes a page of a type an ordinary page again', function (): void {
    usePageTypes();
    $page = Page::factory()->at('/teams')->create(['slug' => 'teams', 'type' => 'team']);

    UpdatePage::run($page, new PageChanges(title: $page->title, slug: 'teams', parentId: null, inMenu: true, type: new PageTypeChoice(null)));

    expect(Page::query()->findOrFail($page->id)->type)->toBeNull();
});

it('keeps the type of a page when the changes say nothing about it', function (): void {
    usePageTypes();
    $page = Page::factory()->at('/teams')->create(['slug' => 'teams', 'type' => 'team']);

    UpdatePage::run($page, new PageChanges(title: 'Onze teams', slug: 'teams', parentId: null, inMenu: true));

    expect(Page::query()->findOrFail($page->id)->type)->toBe('team');
});

it('keeps a type the site no longer defines when the page keeps it', function (): void {
    usePageTypes();
    $page = Page::factory()->at('/teams')->create(['slug' => 'teams', 'type' => 'vervallen']);

    UpdatePage::run($page, new PageChanges(title: 'Onze teams', slug: 'teams', parentId: null, inMenu: true, type: new PageTypeChoice('vervallen')));

    expect(Page::query()->findOrFail($page->id))
        ->title->toBe('Onze teams')
        ->type->toBe('vervallen');
});

it('refuses a type the site does not define and changes nothing', function (): void {
    usePageTypes();
    $page = Page::factory()->at('/teams')->create(['title' => 'Teams', 'slug' => 'teams']);

    expect(fn (): UpdatedPage => UpdatePage::run($page, new PageChanges(title: 'Onze teams', slug: 'teams', parentId: null, inMenu: true, type: new PageTypeChoice('contact'))))
        ->toThrow(UnknownPageType::class);

    expect(Page::query()->findOrFail($page->id))
        ->title->toBe('Teams')
        ->type->toBeNull();
});

it('plans the publication together with the other changes', function (): void {
    Event::fake([PageUpdated::class, PublicationScheduled::class]);
    $editor = Editor::factory()->create();
    $page = Page::factory()->published()->withDraft([])->at('/teams')->create(['title' => 'Teams', 'slug' => 'teams']);

    UpdatePage::run($page, new PageChanges(title: 'Onze teams', slug: 'teams', parentId: null, inMenu: true, editorId: $editor->id,
        schedule: new ScheduleChoice(now()->addDay()->setTime(9, 0)->toImmutable())));

    expect($page->refresh()->title)->toBe('Onze teams')
        ->and($page->publish_at?->toDateTimeString())->toBe(now()->addDay()->setTime(9, 0)->toDateTimeString())
        ->and($page->scheduled_by)->toBe($editor->id);
    Event::assertDispatchedTimes(PageUpdated::class, 1);
    Event::assertDispatchedTimes(PublicationScheduled::class, 1);
});

it('only plans the publication when nothing else changed', function (): void {
    Event::fake([PageUpdated::class]);
    $page = Page::factory()->at('/teams')->create(['title' => 'Teams', 'slug' => 'teams']);

    UpdatePage::run($page, new PageChanges(title: 'Teams', slug: 'teams', parentId: null, inMenu: true,
        schedule: new ScheduleChoice(now()->addDay()->setTime(9, 0)->toImmutable())));

    expect($page->refresh()->publish_at)->not->toBeNull();
    Event::assertNotDispatched(PageUpdated::class);
});

it('takes the planned publication away', function (): void {
    $page = Page::factory()->at('/teams')->scheduledAt(now()->addDay())->create(['title' => 'Teams', 'slug' => 'teams']);

    UpdatePage::run($page, new PageChanges(title: 'Teams', slug: 'teams', parentId: null, inMenu: true, schedule: new ScheduleChoice(null)));

    expect($page->refresh()->publish_at)->toBeNull();
});

it('keeps the planned publication when the changes leave it out', function (): void {
    $moment = CarbonImmutable::parse('2026-11-28 09:00:00');
    $page = Page::factory()->at('/teams')->scheduledAt($moment)->create(['title' => 'Teams', 'slug' => 'teams']);

    UpdatePage::run($page, new PageChanges(title: 'Onze teams', slug: 'teams', parentId: null, inMenu: true));

    expect($page->refresh()->publish_at?->toDateTimeString())->toBe('2026-11-28 09:00:00');
});

it('refuses a moment that passed and changes nothing', function (): void {
    $page = Page::factory()->at('/teams')->create(['title' => 'Teams', 'slug' => 'teams']);

    expect(fn (): UpdatedPage => UpdatePage::run($page, new PageChanges(title: 'Onze teams', slug: 'teams', parentId: null, inMenu: true,
        schedule: new ScheduleChoice(now()->subHour()->toImmutable()))))->toThrow(PublicationMomentPassed::class);
    expect($page->refresh()->title)->toBe('Teams')
        ->and($page->publish_at)->toBeNull();
});

describe('the other menus', function (): void {
    beforeEach(function (): void {
        config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
    });

    it('puts the page in exactly the menus the editor chose', function (): void {
        $page = Page::factory()->at('/contact')->inOtherMenu('footer')->create(['title' => 'Contact', 'slug' => 'contact']);

        UpdatePage::run($page, new PageChanges('Contact', 'contact', null, inMenu: true, menus: ['top-bar']));

        expect(MenuItem::query()->ofPage($page)->pluck('menu')->all())->toBe(['top-bar']);
    });

    it('changes only the menus when nothing else changes, and keeps the time of the last change', function (): void {
        $page = Page::factory()->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact', 'updated_at' => now()->subDay()]);
        $before = $page->updated_at;

        UpdatePage::run($page, new PageChanges('Contact', 'contact', null, inMenu: true, menus: ['footer']));

        expect(MenuItem::query()->ofPage($page)->pluck('menu')->all())->toBe(['footer'])
            ->and($page->refresh()->updated_at->equalTo($before))->toBeTrue();
    });

    it('keeps the menus without a choice', function (): void {
        $page = Page::factory()->at('/contact')->inOtherMenu('footer')->create(['title' => 'Contact', 'slug' => 'contact']);

        UpdatePage::run($page, new PageChanges('Kontakt', 'contact', null, inMenu: true));

        expect(MenuItem::query()->ofPage($page)->pluck('menu')->all())->toBe(['footer']);
    });
});

describe('the tags', function (): void {
    it('gives the page exactly the tags the editor chose, a new one too', function (): void {
        $actie = Tag::factory()->named('Actie')->create();
        $page = Page::factory()->at('/contact')->withTags('Archief')->create(['title' => 'Contact', 'slug' => 'contact']);

        UpdatePage::run($page, new PageChanges('Contact', 'contact', null, inMenu: true, tags: new PageTagChoice([$actie->id], newName: 'Zomer')));

        expect(PageTag::query()->ofPage($page)->with('tag')->get()->map(fn (PageTag $row): string => (string) $row->tag?->name)->sort()->values()->all())
            ->toBe(['Actie', 'Zomer']);
    });

    it('changes only the tags when nothing else changes, and keeps the time of the last change', function (): void {
        $page = Page::factory()->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact', 'updated_at' => now()->subDay()]);
        $before = $page->updated_at;

        UpdatePage::run($page, new PageChanges('Contact', 'contact', null, inMenu: true, tags: new PageTagChoice([], newName: 'Actie')));

        expect(PageTag::query()->ofPage($page)->count())->toBe(1)
            ->and($page->refresh()->updated_at->equalTo($before))->toBeTrue();
    });

    it('keeps the tags without a choice', function (): void {
        $page = Page::factory()->at('/contact')->withTags('Actie')->create(['title' => 'Contact', 'slug' => 'contact']);

        UpdatePage::run($page, new PageChanges('Kontakt', 'contact', null, inMenu: true));

        expect(PageTag::query()->ofPage($page)->count())->toBe(1);
    });

    it('changes nothing when the new name of a tag is refused', function (): void {
        $page = Page::factory()->at('/contact')->withTags('Actie')->create(['title' => 'Contact', 'slug' => 'contact']);

        expect(fn () => UpdatePage::run($page, new PageChanges('Kontakt', 'contact', null, inMenu: true, tags: new PageTagChoice([], newName: str_repeat('a', 41)))))
            ->toThrow(TagNameTooLong::class)
            ->and($page->refresh()->title)->toBe('Contact')
            ->and(PageTag::query()->ofPage($page)->count())->toBe(1);
    });
});

it('keeps an article of a collection under its overview page, without a type, menus or tags', function (string $change): void {
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);
    $changes = match ($change) {
        'parent' => new PageChanges(title: 'Open dag', slug: 'open-dag', parentId: null, inMenu: false),
        'type' => new PageChanges(title: 'Open dag', slug: 'open-dag', parentId: $overview->id, inMenu: false, type: new PageTypeChoice('team')),
        'menus' => new PageChanges(title: 'Open dag', slug: 'open-dag', parentId: $overview->id, inMenu: false, menus: []),
        default => new PageChanges(title: 'Open dag', slug: 'open-dag', parentId: $overview->id, inMenu: false, tags: new PageTagChoice([])),
    };

    expect(fn () => UpdatePage::run($article, $changes))->toThrow(ArticleNotInTree::class)
        ->and(Page::query()->findOrFail($article->id))
        ->parent_id->toBe($overview->id)
        ->type->toBeNull();
})->with(['parent', 'type', 'menus', 'tags']);

it('changes the name and the address of an article under its overview page, and keeps it out of the menu', function (): void {
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);

    UpdatePage::run($article, new PageChanges(title: 'Open *dag* 2027', slug: null, parentId: $overview->id, inMenu: true));

    expect($article->refresh()->load('route'))
        ->title->toBe('Open *dag* 2027')
        ->in_menu->toBeFalse()
        ->parent_id->toBe($overview->id)
        ->and($article->route?->path)->toBe('/nieuws/open-dag-2027');
});

describe('the overview page of a collection', function (): void {
    beforeEach(function (): void {
        useCollections();
    });

    it('gives a page the overview type while no other page has it', function (): void {
        $page = Page::factory()->at('/nieuws')->create(['title' => 'Nieuws', 'slug' => 'nieuws']);

        UpdatePage::run($page, new PageChanges('Nieuws', 'nieuws', null, inMenu: true, type: new PageTypeChoice('nieuwsoverzicht')));

        expect($page->refresh()->type)->toBe('nieuwsoverzicht');
    });

    it('refuses the overview type when another page lists the articles, and changes nothing', function (): void {
        newsOverview();
        $blog = Page::factory()->at('/blog')->create(['title' => 'Blog', 'slug' => 'blog', 'type' => 'landing']);

        expect(fn () => UpdatePage::run($blog, new PageChanges('Weblog', 'blog', null, inMenu: true, type: new PageTypeChoice('nieuwsoverzicht'))))
            ->toThrow(OverviewPageTaken::class)
            ->and($blog->refresh())
            ->type->toBe('landing')
            ->title->toBe('Blog');
    });

    it('keeps the type of the overview page while articles hang under it', function (?string $type): void {
        $overview = newsOverview();
        Page::factory()->article($overview)->at('/nieuws/open-dag')->create();

        expect(fn () => UpdatePage::run($overview, new PageChanges('Nieuws', 'nieuws', null, inMenu: true, type: new PageTypeChoice($type))))
            ->toThrow(PageHasArticles::class)
            ->and($overview->refresh()->type)->toBe('nieuwsoverzicht');
    })->with(['another type' => ['landing'], 'no type' => [null]]);

    it('lets the overview page change its name without its type while articles hang under it', function (): void {
        $overview = newsOverview();
        Page::factory()->article($overview)->at('/nieuws/open-dag')->create();

        UpdatePage::run($overview, new PageChanges('Actueel', 'nieuws', null, inMenu: true));

        expect($overview->refresh())->title->toBe('Actueel')->type->toBe('nieuwsoverzicht');
    });

    it('gives the overview page another type once no article hangs under it', function (): void {
        $overview = newsOverview();

        UpdatePage::run($overview, new PageChanges('Nieuws', 'nieuws', null, inMenu: true, type: new PageTypeChoice('landing')));

        expect($overview->refresh()->type)->toBe('landing');
    });

    it('moves every article and every page under it along to its new address, forwarding what was published', function (): void {
        $editor = Editor::factory()->create();
        $about = Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
        $overview = newsOverview();
        $open = Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);
        $draft = Page::factory()->article($overview)->at('/nieuws/concept')->create(['slug' => 'concept']);
        $archive = Page::factory()->under($overview)->published()->at('/nieuws/archief')->create(['slug' => 'archief']);

        UpdatePage::run($overview, new PageChanges('Nieuws', 'actueel', $about->id, inMenu: true, editorId: $editor->id));

        $paths = fn (Page $page): ?string => Page::query()->with('route')->findOrFail($page->id)->route?->path;

        expect($paths($open))->toBe('/over-ons/actueel/open-dag')
            ->and($paths($draft))->toBe('/over-ons/actueel/concept')
            ->and($paths($archive))->toBe('/over-ons/actueel/archief')
            ->and(Redirect::query()->atPath(PagePath::fromString('/nieuws/open-dag'))->first()?->origin)->toBe(RedirectOrigin::Moved)
            ->and(Redirect::query()->atPath(PagePath::fromString('/nieuws/archief'))->exists())->toBeTrue()
            ->and(Redirect::query()->atPath(PagePath::fromString('/nieuws/concept'))->exists())->toBeFalse()
            ->and(Page::query()->findOrFail($open->id))->collection->toBe('nieuws')->parent_id->toBe($overview->id);
    });
});
