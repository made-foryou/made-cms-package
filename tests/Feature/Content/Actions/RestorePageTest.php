<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\MovePage;
use Made\CmsPackage\Content\Actions\RestorePage;
use Made\CmsPackage\Content\Actions\UpdatePage;
use Made\CmsPackage\Content\Data\PageChanges;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RestoredPage;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Events\PageRestored;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\OverviewPageTaken;
use Made\CmsPackage\Content\Exceptions\PageNotDeleted;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\ParentPageDeleted;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

function deletedPage(Page $page): Page
{
    DeletePage::run($page);

    return Page::query()->withTrashed()->findOrFail($page->id);
}

it('restores a deleted page at the address of its parent and its slug', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = deletedPage(Page::factory()->under($about)->at('/over-ons/team')->create(['slug' => 'team']));

    $restored = RestorePage::run($team)->page;

    expect($restored->trashed())->toBeFalse()
        ->and($restored->route?->path)->toBe('/over-ons/team')
        ->and(Page::query()->find($team->id))->not->toBeNull();
});

it('takes its address back from a redirect', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create(['slug' => 'over-ons']);
    DeletePage::run($page);
    Redirect::factory()->at('/over-ons')->toUrl('/contact')->create();

    expect(RestorePage::run($page)->page->route?->path)->toBe('/over-ons')
        ->and(Redirect::query()->count())->toBe(0);
});

it('takes back the redirect left when it was removed, and says where that sent its visitors', function (): void {
    $home = Page::factory()->published()->at('/')->create(['slug' => 'home']);
    $page = Page::factory()->published()->at('/locatie')->create(['slug' => 'locatie']);
    DeletePage::run($page, $home->id);

    $restored = RestorePage::run(Page::query()->withTrashed()->findOrFail($page->id));

    expect($restored->page->route?->path)->toBe('/locatie')
        ->and($restored->formerDestination?->is($home))->toBeTrue()
        ->and(Redirect::query()->atPath(PagePath::fromString('/locatie'))->exists())->toBeFalse();
});

it('names no former destination when no redirect of its removal stood at its address', function (): void {
    $page = deletedPage(Page::factory()->published()->at('/locatie')->create(['slug' => 'locatie']));

    expect(RestorePage::run($page)->formerDestination)->toBeNull();
});

it('restores a page at the top', function (): void {
    $page = deletedPage(Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']));

    expect(RestorePage::run($page)->page->route?->path)->toBe('/over-ons');
});

it('puts the restored page last among its siblings', function (): void {
    $page = deletedPage(Page::factory()->atPosition(0)->at('/a')->create(['slug' => 'a']));
    Page::factory()->atPosition(0)->at('/b')->create(['slug' => 'b']);
    Page::factory()->atPosition(1)->at('/c')->create(['slug' => 'c']);

    expect(RestorePage::run($page)->page->position)->toBe(2);
});

it('follows a parent that changed its address meanwhile', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = deletedPage(Page::factory()->under($about)->at('/over-ons/team')->create(['slug' => 'team']));

    UpdatePage::run($about, new PageChanges(title: 'Vereniging', slug: 'vereniging', parentId: null, inMenu: true));

    expect(RestorePage::run($team)->page->route?->path)->toBe('/vereniging/team');
});

it('refuses a page that is not deleted', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    expect(fn (): RestoredPage => RestorePage::run($page))->toThrow(PageNotDeleted::class);
});

it('refuses a page whose parent is deleted', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = deletedPage(Page::factory()->under($about)->at('/over-ons/team')->create(['slug' => 'team']));
    DeletePage::run($about);

    expect(fn (): RestoredPage => RestorePage::run($team))->toThrow(ParentPageDeleted::class);

    expect(Page::query()->withTrashed()->findOrFail($team->id)->trashed())->toBeTrue();
});

it('refuses an address another page took meanwhile', function (): void {
    $page = deletedPage(Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']));
    Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);

    expect(fn (): RestoredPage => RestorePage::run($page))->toThrow(PagePathTaken::class);

    expect(Page::query()->withTrashed()->findOrFail($page->id)->trashed())->toBeTrue();
});

it('leaves the pages under it deleted', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = deletedPage(Page::factory()->under($about)->at('/over-ons/team')->create(['slug' => 'team']));
    $about = deletedPage($about);

    RestorePage::run($about);

    expect(Page::query()->withTrashed()->findOrFail($team->id)->trashed())->toBeTrue();
});

it('dispatches an event with the page and its address', function (): void {
    Event::fake([PageRestored::class]);
    $page = deletedPage(Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']));

    RestorePage::run($page);

    Event::assertDispatched(PageRestored::class, fn (PageRestored $event): bool => $event->page->is($page) && $event->path->value === '/over-ons');
});

it('refuses an address that got too long meanwhile and leaves the page deleted', function (): void {
    $above = Page::factory()->atPosition(0)->at('/'.str_repeat('b', 120))->create(['slug' => str_repeat('b', 120)]);
    $parent = Page::factory()->atPosition(1)->at('/'.str_repeat('a', 120))->create(['slug' => str_repeat('a', 120)]);
    $page = deletedPage(Page::factory()->under($parent)->at('/'.str_repeat('a', 120).'/'.str_repeat('d', 13))->create(['slug' => str_repeat('d', 13)]));

    // The parent moves to 242 characters, so the page would be 256.
    MovePage::run($parent, $above->id);

    expect(fn (): RestoredPage => RestorePage::run($page))->toThrow(PagePathTooLong::class);

    expect(Page::query()->withTrashed()->findOrFail($page->id)->trashed())->toBeTrue();
});

it('refuses an address another request stores at the same moment, as a taken address', function (): void {
    Event::fake([PageRestored::class]);
    $page = deletedPage(Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']));
    claimAddressFirst();

    expect(fn (): RestoredPage => RestorePage::run($page))->toThrow(PagePathTaken::class, 'There is already a page at [/over-ons].');

    expect(Page::query()->withTrashed()->findOrFail($page->id)->trashed())->toBeTrue();
    Event::assertNotDispatched(PageRestored::class);
});

it('refuses a page another request restored at the same moment', function (): void {
    Event::fake([PageRestored::class]);
    $page = deletedPage(Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']));
    // The other request restores the page after this one read it, and commits before this one starts writing.
    $competing = true;
    DB::connection()->beforeStartingTransaction(static function () use (&$competing, $page): void {
        if ($competing) {
            $competing = false;
            DB::table('cms_pages')->where('id', $page->id)->update(['deleted_at' => null]);
            DB::table('cms_routes')->insert(['path' => '/over-ons', 'routable_type' => 'cms_page', 'routable_id' => $page->id, 'created_at' => now(), 'updated_at' => now()]);
        }
    });

    expect(fn (): RestoredPage => RestorePage::run($page))->toThrow(PageNotDeleted::class);

    expect(Page::query()->with('route')->findOrFail($page->id)->route?->path)->toBe('/over-ons');
    Event::assertNotDispatched(PageRestored::class);
});

it('notes the editor who restores the page', function (): void {
    $editor = Editor::factory()->create();
    $page = deletedPage(Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']));

    RestorePage::run($page, editorId: $editor->id);

    expect(Page::query()->findOrFail($page->id)->updated_by)->toBe($editor->id);
});

it('puts the restored page last in the other menus it was in', function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);
    $page = Page::factory()->inOtherMenu('footer', 0)->deletedAt(now())->create(['slug' => 'privacy']);
    $contact = Page::factory()->at('/contact')->inOtherMenu('footer', 1)->create(['slug' => 'contact']);
    $terms = Page::factory()->at('/voorwaarden')->inOtherMenu('footer', 2)->create(['slug' => 'voorwaarden']);

    RestorePage::run($page);

    expect(MenuItem::query()->inMenu('footer')->ofPagesNotDeleted()->inMenuOrder()->pluck('page_id')->all())->toBe([$contact->id, $terms->id, $page->id]);
});

it('refuses to bring back the overview page of a collection once another page lists its articles', function (): void {
    useCollections();
    $overview = deletedPage(newsOverview());
    $blog = newsOverview('/blog');

    expect(fn () => RestorePage::run($overview))->toThrow(OverviewPageTaken::class)
        ->and(Page::query()->withTrashed()->findOrFail($overview->id)->trashed())->toBeTrue()
        ->and(Page::query()->findOrFail($blog->id)->type)->toBe('nieuwsoverzicht');
});

it('brings a featured article back featured, as deleting is undone', function (): void {
    useCollections();
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->published()->featured()->datedAt(now()->subWeek())->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);
    DeletePage::run($article, $overview->id);

    RestorePage::run(Page::query()->withTrashed()->findOrFail($article->id));

    expect(Page::query()->findOrFail($article->id)->featured)->toBeTrue();
});

it('brings back the overview page of a collection with its type while no other page has it', function (): void {
    useCollections();
    $overview = deletedPage(newsOverview());

    expect(RestorePage::run($overview)->page)->type->toBe('nieuwsoverzicht')->trashed()->toBeFalse();
});

it('brings an article back at its address, taking back the redirect its removal left', function (): void {
    useCollections();
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->published()->datedAt(now()->subWeek())->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);
    DeletePage::run($article, $overview->id);

    $restored = RestorePage::run(Page::query()->withTrashed()->findOrFail($article->id));
    $stored = Page::query()->with('route')->findOrFail($article->id);

    expect($stored->route?->path)->toBe('/nieuws/open-dag')
        ->and($stored->parent_id)->toBe($overview->id)
        ->and($stored->status)->toBe(PageStatus::Published)
        ->and($stored->dated_at)->not->toBeNull()
        ->and($restored->formerDestination?->is($overview))->toBeTrue()
        ->and(Redirect::query()->count())->toBe(0);
});

it('leaves the places of the tree alone when it restores an article', function (): void {
    useCollections();
    $overview = newsOverview();
    $archive = Page::factory()->under($overview)->atPosition(3)->at('/nieuws/archief')->create(['slug' => 'archief']);
    $article = deletedPage(Page::factory()->article($overview)->atPosition(0)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']));

    $restored = RestorePage::run($article)->page;

    expect($restored->position)->toBe(0)
        ->and($archive->refresh()->position)->toBe(3);
});

it('brings an article back under the overview page there is now', function (): void {
    useCollections();
    $former = newsOverview();
    $article = deletedPage(Page::factory()->article($former)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']));
    $former->forceFill(['type' => null])->save();
    $overview = newsOverview('/actueel');

    $restored = RestorePage::run($article)->page;

    expect($restored->parent_id)->toBe($overview->id)
        ->and($restored->route?->path)->toBe('/actueel/open-dag');
});

it('brings an article back once its deleted overview page has a successor', function (): void {
    useCollections();
    $former = newsOverview();
    $article = deletedPage(Page::factory()->article($former)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']));
    deletedPage($former);
    $overview = newsOverview('/actueel');

    expect(RestorePage::run($article)->page->route?->path)->toBe('/actueel/open-dag')
        ->and(Page::query()->withTrashed()->findOrFail($former->id)->trashed())->toBeTrue()
        ->and($overview->refresh()->trashed())->toBeFalse();
});

it('refuses an article without an overview page, also one of a collection the site dropped, and leaves it deleted', function (Closure $setUp): void {
    Event::fake([PageRestored::class]);
    useCollections();
    $overview = newsOverview();
    $article = deletedPage(Page::factory()->article($overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']));
    $setUp($overview);

    expect(fn () => RestorePage::run($article))->toThrow(OverviewPageMissing::class)
        ->and(Page::query()->withTrashed()->findOrFail($article->id)->trashed())->toBeTrue();
    Event::assertNotDispatched(PageRestored::class);
})->with([
    'the overview page deleted' => [fn (Page $overview) => DeletePage::run($overview)],
    'the overview page without its type' => [fn (Page $overview) => $overview->forceFill(['type' => null])->save()],
    'a collection the site dropped' => [fn () => useCollectionsWith()],
]);
