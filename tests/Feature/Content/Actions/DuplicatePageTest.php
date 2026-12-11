<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\DuplicatePage;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageSlug;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Events\PageCreated;
use Made\CmsPackage\Content\Events\PageDuplicated;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaUsage;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Models\Route;

beforeEach(function (): void {
    useStripTypes();
});

/**
 * The pages under a parent in the order of the menu, as "position title".
 *
 * @return list<string>
 */
function duplicatedSiblings(?Page $parent): array
{
    return Page::query()->childrenOf($parent)->inMenuOrder()->get()
        ->map(static fn (Page $page): string => "{$page->position} {$page->title}")
        ->values()
        ->all();
}

/**
 * The stored strips without their ids, to compare a copy with its original.
 *
 * @param  list<array<string, mixed>>  $strips
 * @return list<array<string, mixed>>
 */
function withoutStripIds(array $strips): array
{
    return array_map(static fn (array $strip): array => [...$strip, 'id' => null], $strips);
}

it('puts a draft copy right after the original, under the same parent', function (): void {
    $parent = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    Page::factory()->under($parent)->atPosition(0)->at('/over-ons/bestuur')->create(['title' => 'Bestuur', 'slug' => 'bestuur']);
    $team = Page::factory()->under($parent)->atPosition(1)->published()->at('/over-ons/team')->create(['title' => 'Team', 'slug' => 'team']);
    Page::factory()->under($parent)->atPosition(2)->at('/over-ons/contact')->create(['title' => 'Contact', 'slug' => 'contact']);

    $copy = DuplicatePage::run($team);

    $stored = Page::query()->with('route')->findOrFail($copy->id);

    expect($stored->title)->toBe('Team (kopie)')
        ->and($stored->slug)->toBe('team-kopie')
        ->and($stored->route?->path)->toBe('/over-ons/team-kopie')
        ->and($stored->parent_id)->toBe($parent->id)
        ->and($stored->status)->toBe(PageStatus::Draft)
        ->and($stored->published_at)->toBeNull()
        ->and($stored->strips)->toBe([])
        ->and($copy->route?->path)->toBe('/over-ons/team-kopie')
        ->and(duplicatedSiblings($parent))->toBe(['0 Bestuur', '1 Team', '2 Team (kopie)', '3 Contact']);
});

it('leaves the pages under the original where they are', function (): void {
    $team = Page::factory()->at('/team')->create(['title' => 'Team', 'slug' => 'team']);
    Page::factory()->under($team)->at('/team/heren')->create(['title' => 'Heren', 'slug' => 'heren']);

    $copy = DuplicatePage::run($team);

    expect(Page::query()->count())->toBe(3)
        ->and(Page::query()->childrenOf($copy)->exists())->toBeFalse()
        ->and(duplicatedSiblings($team))->toBe(['0 Heren']);
});

it('numbers the address of a copy when that address is taken', function (): void {
    $team = Page::factory()->at('/team')->create(['title' => 'Team', 'slug' => 'team']);

    expect(DuplicatePage::run($team)->route?->path)->toBe('/team-kopie')
        ->and(DuplicatePage::run($team)->route?->path)->toBe('/team-kopie-2')
        ->and(DuplicatePage::run($team)->route?->path)->toBe('/team-kopie-3');
});

it('never takes the address of a redirect, which it passes by', function (): void {
    $team = Page::factory()->at('/team')->create(['title' => 'Team', 'slug' => 'team']);
    Redirect::factory()->at('/team-kopie')->toUrl('https://www.nttb.nl')->create();

    expect(DuplicatePage::run($team)->route?->path)->toBe('/team-kopie-2')
        ->and(Redirect::query()->count())->toBe(1);
});

it('takes the address a deleted page left', function (): void {
    $team = Page::factory()->at('/team')->create(['title' => 'Team', 'slug' => 'team']);
    DeletePage::run(DuplicatePage::run($team));

    expect(DuplicatePage::run($team)->route?->path)->toBe('/team-kopie');
});

it('shortens a long slug so that the copy fits', function (): void {
    $slug = str_repeat('a', 118);
    $page = Page::factory()->at('/'.$slug)->create(['slug' => $slug]);

    $first = DuplicatePage::run($page);
    $second = DuplicatePage::run($page);

    expect($first->slug)->toBe(str_repeat('a', 114).'-kopie')
        ->and(mb_strlen($first->slug))->toBe(PageSlug::MAX_LENGTH)
        ->and($second->slug)->toBe(str_repeat('a', 112).'-kopie-2');
});

it('shortens the slug so that the address of the copy fits', function (): void {
    $parentPath = '/'.str_repeat('a', 120).'/'.str_repeat('b', 120);
    $parent = Page::factory()->at($parentPath)->create(['slug' => str_repeat('b', 120)]);
    $page = Page::factory()->under($parent)->at($parentPath.'/'.str_repeat('c', 12))->create(['slug' => str_repeat('c', 12)]);

    $copy = DuplicatePage::run($page);

    expect($copy->route?->path)->toBe($parentPath.'/cccccc-kopie')
        ->and(mb_strlen((string) $copy->route?->path))->toBe(PagePath::MAX_LENGTH);
});

it('refuses a copy whose address cannot fit and stores nothing', function (): void {
    Event::fake([PageDuplicated::class]);
    $parentPath = '/'.str_repeat('a', 120).'/'.str_repeat('b', 120).'/'.str_repeat('d', 6);
    $parent = Page::factory()->at($parentPath)->create(['slug' => str_repeat('d', 6)]);
    $page = Page::factory()->under($parent)->at($parentPath.'/c')->create(['slug' => 'c']);

    expect(fn (): Page => DuplicatePage::run($page))->toThrow(PagePathTooLong::class);

    expect(Page::query()->count())->toBe(2)
        ->and(Route::query()->count())->toBe(2);
    Event::assertNotDispatched(PageDuplicated::class);
});

it('copies the type, the meta, the visibility and the place in the menu', function (): void {
    usePageTypes();
    $page = Page::factory()->at('/team')->hidden()->inMenu(false)->withMeta('Ons team', 'Wie er spelen.')->noindex()->outOfSitemap()
        ->create(['slug' => 'team', 'type' => 'team']);

    $copy = Page::query()->findOrFail(DuplicatePage::run($page)->id);

    expect($copy->type)->toBe('team')
        ->and($copy->hidden)->toBeTrue()
        ->and($copy->in_menu)->toBeFalse()
        ->and($copy->meta_title)->toBe('Ons team')
        ->and($copy->meta_description)->toBe('Wie er spelen.')
        ->and($copy->indexable)->toBeFalse()
        ->and($copy->in_sitemap)->toBeFalse();
});

it('keeps a type the site no longer defines', function (): void {
    $page = Page::factory()->at('/team')->create(['slug' => 'team', 'type' => 'vervallen']);

    expect(Page::query()->findOrFail(DuplicatePage::run($page)->id)->type)->toBe('vervallen');
});

it('copies the share image with its place in the usage', function (): void {
    $media = Media::factory()->create();
    $page = Page::factory()->at('/team')->withShareImage($media)->create(['slug' => 'team']);

    $copy = DuplicatePage::run($page);

    expect(Page::query()->findOrFail($copy->id)->share_image_id)->toBe($media->id)
        ->and(MediaUsage::query()->onPage($copy)->where('version', UsageVersion::Page->value)->value('media_id'))->toBe($media->id);
});

it('copies the draft of the original as the draft of the copy, with new strip ids', function (): void {
    $photo = Media::factory()->create();
    $draft = [
        storedStrip('hero', ['kop' => 'Welkom', 'foto' => $photo->id], id: 'a'),
        storedStrip('cards', ['kaarten' => [['id' => 'kaart-1', 'titel' => 'Een', 'icoon' => null]]], visible: false, id: 'b'),
    ];
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['kop' => 'Oud'], id: 'oud')])->withDraft($draft)->at('/team')
        ->create(['slug' => 'team']);

    $copy = Page::query()->findOrFail(DuplicatePage::run($page)->id);
    $copied = $copy->draft_strips ?? [];
    $ids = array_column($copied, 'id');

    expect($copy->strips)->toBe([])
        ->and($copy->draft_started_at)->not->toBeNull()
        ->and($ids)->toHaveCount(2)
        ->and($ids)->each->toBeUuid()
        ->and(withoutStripIds($copied))->toBeStoredAs(withoutStripIds($draft))
        ->and(MediaUsage::query()->onPage($copy)->get()->map(static fn (MediaUsage $usage): array => [$usage->version, $usage->strip_id, $usage->field, $usage->media_id])->all())
        ->toBe([[UsageVersion::Draft, $ids[0], 'foto', $photo->id]]);
});

it('copies the published strips when the original has no draft', function (): void {
    $strips = [storedStrip('hero', ['kop' => 'Welkom'], id: 'a')];
    $page = Page::factory()->published()->withStrips($strips)->at('/team')->create(['slug' => 'team']);

    $copy = Page::query()->findOrFail(DuplicatePage::run($page)->id);

    expect($copy->strips)->toBe([])
        ->and(withoutStripIds($copy->draft_strips ?? []))->toBeStoredAs(withoutStripIds($strips))
        ->and(($copy->draft_strips ?? [])[0]['id'] ?? null)->not->toBe('a');
});

it('leaves out the strips whose type left the catalogue', function (): void {
    $hero = storedStrip('hero', ['kop' => 'Welkom'], id: 'a');
    $page = Page::factory()->withDraft([$hero, storedStrip('vervallen', ['tekst' => 'Bewaard'], id: 'b')])->at('/team')->create(['slug' => 'team']);

    $copy = Page::query()->findOrFail(DuplicatePage::run($page)->id);

    expect(withoutStripIds($copy->draft_strips ?? []))->toBeStoredAs(withoutStripIds([$hero]));
});

it('gives a copy without strips no draft', function (array $strips): void {
    $page = Page::factory()->withDraft($strips)->at('/team')->create(['slug' => 'team']);

    $copy = Page::query()->findOrFail(DuplicatePage::run($page)->id);

    expect($copy->draft_strips)->toBeNull()
        ->and($copy->draft_started_at)->toBeNull();
})->with([
    'none' => [[]],
    'only of a type that left the catalogue' => [[storedStrip('vervallen', ['tekst' => 'Bewaard'], id: 'b')]],
]);

it('leaves the original as it was', function (): void {
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['kop' => 'Welkom'], id: 'a')])->withDraft([])->at('/team')
        ->create(['slug' => 'team']);
    $before = Page::query()->findOrFail($page->id)->getAttributes();
    $this->travel(1)->minutes();

    DuplicatePage::run($page, Editor::factory()->create()->id);

    expect(Page::query()->findOrFail($page->id)->getAttributes())->toBe($before);
});

it('makes an ordinary page at the top right after the home page from the home page', function (): void {
    $home = Page::factory()->at('/')->create(['title' => 'Home', 'slug' => 'home']);
    Page::factory()->atPosition(1)->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);

    $copy = DuplicatePage::run($home);

    expect($copy->parent_id)->toBeNull()
        ->and($copy->route?->path)->toBe('/home-kopie')
        ->and(duplicatedSiblings(null))->toBe(['0 Home', '1 Home (kopie)', '2 Contact']);
});

it('puts the copy of a page under the home page at the top of the addresses', function (): void {
    $home = Page::factory()->at('/')->create(['slug' => 'home']);
    $team = Page::factory()->under($home)->at('/team')->create(['slug' => 'team']);

    $copy = DuplicatePage::run($team);

    expect($copy->parent_id)->toBe($home->id)
        ->and($copy->route?->path)->toBe('/team-kopie');
});

it('notes the editor who copies the page', function (): void {
    $editor = Editor::factory()->create();
    $page = Page::factory()->withDraft([storedStrip('hero', id: 'a')])->at('/team')->create(['slug' => 'team']);

    $copy = Page::query()->findOrFail(DuplicatePage::run($page, $editor->id)->id);

    expect($copy->created_by)->toBe($editor->id)
        ->and($copy->updated_by)->toBe($editor->id);
});

it('does not know who copied a page without an editor', function (): void {
    $page = Page::factory()->at('/team')->create(['slug' => 'team']);

    $copy = Page::query()->findOrFail(DuplicatePage::run($page)->id);

    expect($copy->created_by)->toBeNull()
        ->and($copy->updated_by)->toBeNull();
});

it('dispatches an event with the copy and the original, and no event of a new page', function (): void {
    Event::fake([PageCreated::class, PageDuplicated::class]);
    $page = Page::factory()->at('/team')->create(['slug' => 'team']);

    $copy = DuplicatePage::run($page);

    Event::assertDispatched(PageDuplicated::class, fn (PageDuplicated $event): bool => $event->page->is($copy) && $event->original->is($page));
    Event::assertNotDispatched(PageCreated::class);
});

it('refuses an address another request stores at the same moment, as a taken address', function (): void {
    Event::fake([PageDuplicated::class]);
    $page = Page::factory()->at('/team')->create(['slug' => 'team']);
    claimAddressFirst();

    expect(fn (): Page => DuplicatePage::run($page))->toThrow(PagePathTaken::class, 'There is already a page at [/team-kopie].');

    expect(Page::query()->count())->toBe(1)
        ->and(Route::query()->count())->toBe(1);
    Event::assertNotDispatched(PageDuplicated::class);
});

it('refuses a page deleted after it was loaded', function (): void {
    $page = Page::factory()->at('/team')->create(['slug' => 'team']);
    DeletePage::run(Page::query()->findOrFail($page->id));

    expect(fn (): Page => DuplicatePage::run($page))->toThrow(ModelNotFoundException::class);
});

it('puts the copy in the other menus of the page, right after it', function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
    $page = Page::factory()->at('/contact')->inOtherMenu('footer', 0)->inOtherMenu('top-bar', 1)->create(['slug' => 'contact']);
    $privacy = Page::factory()->at('/privacy')->inOtherMenu('footer', 1)->create(['slug' => 'privacy']);
    $news = Page::factory()->at('/nieuws')->inOtherMenu('top-bar', 0)->create(['slug' => 'nieuws']);
    MenuItem::factory()->for($page)->create(['menu' => 'sidebar']);

    $copy = DuplicatePage::run($page);

    expect(MenuItem::query()->inMenu('footer')->inMenuOrder()->pluck('page_id')->all())->toBe([$page->id, $copy->id, $privacy->id])
        ->and(MenuItem::query()->inMenu('top-bar')->inMenuOrder()->pluck('page_id')->all())->toBe([$news->id, $page->id, $copy->id])
        ->and(MenuItem::query()->ofPage($copy)->orderBy('menu')->pluck('menu')->all())->toBe(['footer', 'top-bar']);
});

it('gives the copy the tags of the page', function (): void {
    $page = Page::factory()->at('/contact')->withTags('Actie', 'Nakijken')->create(['slug' => 'contact']);

    $copy = DuplicatePage::run($page);

    expect(PageTag::query()->ofPage($copy)->orderBy('tag_id')->pluck('tag_id')->all())
        ->toBe(PageTag::query()->ofPage($page)->orderBy('tag_id')->pluck('tag_id')->all())
        ->and(PageTag::query()->ofPage($copy)->count())->toBe(2);
});

it('gives the copy of the overview page of a collection no type and leaves the articles under the original', function (): void {
    useCollections();
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create();

    $copy = Page::query()->findOrFail(DuplicatePage::run($overview)->id);

    expect($copy->type)->toBeNull()
        ->and($copy->collection)->toBeNull()
        ->and(Page::query()->findOrFail($article->id)->parent_id)->toBe($overview->id)
        ->and(Page::query()->where('parent_id', $copy->id)->count())->toBe(0);
});

it('copies an article into a draft of the same collection under its overview page, in its category, without its date and never featured', function (): void {
    useCollections();
    $youth = Category::factory()->named('Jeugd')->create();
    $author = Editor::factory()->create();
    $editor = Editor::factory()->create();
    $photo = Media::factory()->create();
    $share = Media::factory()->create();
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->inCategory($youth)->published()->featured()->datedAt(now()->subWeek())->byAuthor($author, shown: false)
        ->withPhoto($photo)->withShareImage($share)->withMeta('Open dag', 'Kom kijken.')->noindex()
        ->withStrips([storedStrip('hero', ['kop' => 'Welkom'], id: 'a')])->at('/nieuws/open-dag')
        ->create(['title' => 'Open *dag*', 'slug' => 'open-dag', 'summary' => 'Een dag vol voetbal.']);

    $copy = Page::query()->with('route')->findOrFail(DuplicatePage::run($article, $editor->id)->id);

    expect($copy->collection)->toBe('nieuws')
        ->and($copy->parent_id)->toBe($overview->id)
        ->and($copy->title)->toBe('Open *dag* (kopie)')
        ->and($copy->route?->path)->toBe('/nieuws/open-dag-kopie')
        ->and($copy->status)->toBe(PageStatus::Draft)
        ->and($copy->dated_at)->toBeNull()
        ->and($copy->featured)->toBeFalse()
        ->and($copy->author_id)->toBe($editor->id)
        ->and($copy->author_shown)->toBeFalse()
        ->and($copy->summary)->toBe('Een dag vol voetbal.')
        ->and($copy->photo_id)->toBe($photo->id)
        ->and($copy->category_id)->toBe($youth->id)
        ->and($copy->share_image_id)->toBe($share->id)
        ->and($copy->meta_title)->toBe('Open dag')
        ->and($copy->meta_description)->toBe('Kom kijken.')
        ->and($copy->indexable)->toBeFalse()
        ->and($copy->in_menu)->toBeFalse()
        ->and($copy->type)->toBeNull()
        ->and(withoutStripIds($copy->draft_strips ?? []))->toBeStoredAs(withoutStripIds([storedStrip('hero', ['kop' => 'Welkom'], id: 'a')]))
        ->and(MediaUsage::query()->onPage($copy)->orderBy('media_id')->pluck('media_id')->all())->toBe([$photo->id, $share->id]);
});

it('numbers the address of a copy of an article when that address is taken', function (): void {
    useCollections();
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);
    Page::factory()->article($overview)->at('/nieuws/open-dag-kopie')->create(['slug' => 'open-dag-kopie']);

    expect(DuplicatePage::run($article)->route?->path)->toBe('/nieuws/open-dag-kopie-2');
});

it('leaves the tree, the menus and the tags alone when it copies an article', function (): void {
    useCollections();
    $overview = newsOverview();
    $archive = Page::factory()->under($overview)->atPosition(3)->at('/nieuws/archief')->create(['slug' => 'archief']);
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);

    $copy = DuplicatePage::run($article);

    expect($archive->refresh()->position)->toBe(3)
        ->and(MenuItem::query()->count())->toBe(0)
        ->and(PageTag::query()->count())->toBe(0)
        ->and(Page::query()->inTree()->whereKey($copy->id)->exists())->toBeFalse();
});

it('copies an article under the overview page there is now', function (): void {
    useCollections();
    $former = newsOverview();
    $article = Page::factory()->article($former)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);
    $former->forceFill(['type' => null])->save();
    $overview = newsOverview('/actueel');

    $copy = DuplicatePage::run($article);

    expect($copy->parent_id)->toBe($overview->id)
        ->and($copy->route?->path)->toBe('/actueel/open-dag-kopie');
});

it('refuses to copy an article without an overview page, or of a collection the site no longer has, and stores nothing', function (Closure $setUp): void {
    Event::fake([PageDuplicated::class]);
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);
    $setUp($overview);

    expect(fn () => DuplicatePage::run($article))->toThrow(OverviewPageMissing::class)
        ->and(Page::query()->withTrashed()->count())->toBe(2);
    Event::assertNotDispatched(PageDuplicated::class);
})->with([
    'no overview page' => [function (Page $overview): void {
        useCollections();
        $overview->forceFill(['type' => null])->save();
    }],
    'a collection the site dropped' => [function (): void {
        useCollectionsWith();
    }],
]);
