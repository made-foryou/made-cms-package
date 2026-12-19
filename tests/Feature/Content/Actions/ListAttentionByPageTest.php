<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\ListAttentionByPage;
use Made\CmsPackage\Content\Actions\ListPageAttention;
use Made\CmsPackage\Content\Actions\SyncMediaUsage;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Data\PagesAttention;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Database\Factories\Content\PageFactory;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Hero;

beforeEach(function (): void {
    config(['app.url' => 'https://example.test', 'app.name' => 'TTV Merwestad']);
});

it('gives what every page asks for attention by its id', function (): void {
    $teams = Page::factory()->published()->withMeta('Onze teams')->at('/teams')->create();
    $about = Page::factory()->published()->withMeta(null, 'Wie we zijn.')->at('/over-ons')->create(['title' => 'Over ons']);

    $attention = ListAttentionByPage::run();

    expect(array_map(static fn (AttentionItem $item): AttentionReason => $item->reason, $attention->of($teams->id)->items))
        ->toBe([AttentionReason::MetaDescriptionMissing])
        ->and($attention->of($about->id)->isEmpty())->toBeTrue();
});

it('leaves out that a page is still empty, which only its own screen points out', function (): void {
    $empty = Page::factory()->at('/jeugd')->create();

    expect(ListAttentionByPage::run()->of($empty->id)->isEmpty())->toBeTrue();
});

it('leaves out the deleted pages', function (): void {
    $page = Page::factory()->published()->at('/teams')->deletedAt(now())->create();

    expect(ListAttentionByPage::run()->of($page->id)->isEmpty())->toBeTrue();
});

it('tells which pages give a visitor more than one h1 in their strips', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new InlineStripType('kop', [Heading::make('kop')->tag('h1')], 'Kop')]));
    $teams = Page::factory()->published()->withMeta('Onze teams', 'Alle teams.')->at('/teams')
        ->withStrips([storedStrip('kop', ['kop' => 'Onze teams']), storedStrip('kop', ['kop' => 'Jeugd'])])
        ->create();
    $about = Page::factory()->published()->withMeta('Over ons', 'Wie we zijn.')->at('/over-ons')
        ->withStrips([storedStrip('kop', ['kop' => 'Over ons'])])
        ->create();

    $attention = ListAttentionByPage::run();

    expect(array_map(static fn (AttentionItem $item): AttentionReason => $item->reason, $attention->of($teams->id)->items))
        ->toBe([AttentionReason::ManyH1])
        ->and($attention->of($about->id)->isEmpty())->toBeTrue();
});

it('flags every page that shares its title in Google with another, but not a noindex twin', function (): void {
    config(['app.name' => 'TTV Merwestad']);
    $contact = Page::factory()->published()->withMeta('Contact | TTV Merwestad', 'Bel of mail ons.')->at('/contact')->create(['title' => 'Contact']);
    $join = Page::factory()->published()->withMeta('contact | ttv merwestad', 'Word lid.')->at('/lid-worden')->create(['title' => 'Lid worden']);
    $intern = Page::factory()->published()->noindex()->withMeta('Contact | TTV Merwestad', 'Intern.')->at('/intern')->create(['title' => 'Intern']);

    $attention = ListAttentionByPage::run();
    $reasons = static fn (Page $page): array => array_map(static fn (AttentionItem $item): AttentionReason => $item->reason, $attention->of($page->id)->items);

    expect($reasons($contact))->toBe([AttentionReason::MetaTitleShared])
        ->and($attention->of($contact->id)->items[0]->names)->toBe(['Lid worden'])
        ->and($reasons($join))->toBe([AttentionReason::MetaTitleShared])
        ->and($reasons($intern))->toBe([]);
});

it('reads the pages, their addresses, their photos without an alt text and their links once, however many pages there are', function (int $count): void {
    app()->instance(StripTypes::class, new StripTypes([new Hero, new InlineStripType('kop', [Heading::make('kop')->tag('h1')], 'Kop')]));

    // Published, shown in Google and without a title of their own: the title Google gets needs the address. Their
    // strips give two h1's, which the source reads from the strips loaded with the page.
    for ($i = 0; $i < $count; $i++) {
        $page = Page::factory()->published()->at('/pagina-'.$i)
            ->withStrips([storedStrip('hero', ['foto' => Media::factory()->create()->id]), storedStrip('kop', ['kop' => 'Een']), storedStrip('kop', ['kop' => 'Twee'])])
            ->create();
        SyncMediaUsage::run($page);
        LinkUsage::factory()->create([
            'page_id' => $page->id,
            'link_id' => Link::factory()->toPage(Page::factory()->create(['deleted_at' => now()]))->create()->id,
            'strip_id' => $page->strips[0]['id'],
        ]);
    }

    DB::enableQueryLog();
    $attention = ListAttentionByPage::run();

    // The pages, their addresses, the places of their files without an alt text, the places of their links, the
    // destinations of those and the pages of those destinations, in the bin too.
    expect(DB::getQueryLog())->toHaveCount(6)
        ->and($attention->flagged())->toBe($count)
        ->and($attention->reasons())->toContain(AttentionReason::ImageWithoutAlt, AttentionReason::ManyH1, AttentionReason::BrokenLink);
})->with([3, 30]);

it('leaves the articles of a collection out of the list of pages', function (): void {
    $overview = newsOverview();
    Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create();

    expect(ListAttentionByPage::run()->flagged())->toBe(1);
});

it('gives what the articles of a collection ask for attention, without the pages of the tree', function (): void {
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create(['title' => 'Open dag']);
    Page::factory()->article($overview, 'blog')->published()->at('/nieuws/blog')->create(['title' => 'Blog']);

    $attention = ListAttentionByPage::run('nieuws');

    expect(array_map(static fn (AttentionItem $item): AttentionReason => $item->reason, $attention->of($article->id)->items))
        ->toBe([AttentionReason::MetaDescriptionMissing])
        ->and($attention->of($overview->id)->isEmpty())->toBeTrue()
        ->and($attention->flagged())->toBe(1);
});

it('gives of an article the photo without an alt text, but not what only its own screen points out', function (): void {
    $overview = newsOverview();
    $withoutPhoto = Page::factory()->article($overview)->published()->withMeta(null, 'Kom kijken.')->withDraft([storedStrip()])
        ->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'summary' => null]);
    $photo = Media::factory()->create(['alt' => null]);
    $withPhoto = Page::factory()->article($overview)->published()->withMeta(null, 'Kom spelen.')->withPhoto($photo)
        ->at('/nieuws/toernooi')->create(['title' => 'Toernooi', 'summary' => 'Kom spelen.']);
    SyncMediaUsage::run($withPhoto);

    $attention = ListAttentionByPage::run('nieuws');

    expect($attention->of($withoutPhoto->id)->isEmpty())->toBeTrue()
        ->and(array_map(static fn (AttentionItem $item): AttentionReason => $item->reason, $attention->of($withPhoto->id)->items))
        ->toBe([AttentionReason::ArticlePhotoWithoutAlt]);
});

it('reads the articles and the places of their photos without an alt text once, however many there are', function (int $count): void {
    $overview = newsOverview();

    for ($i = 0; $i < $count; $i++) {
        $article = Page::factory()->article($overview)->published()->withPhoto(Media::factory()->create(['alt' => null]))
            ->at('/nieuws/bericht-'.$i)->create();
        SyncMediaUsage::run($article);
    }

    DB::enableQueryLog();
    $attention = ListAttentionByPage::run('nieuws');

    // The articles, their addresses, the places of their files without an alt text and the places of their links.
    expect(DB::getQueryLog())->toHaveCount(4)
        ->and($attention->flagged())->toBe($count)
        ->and($attention->reasons())->toContain(AttentionReason::ArticlePhotoWithoutAlt);
})->with([3, 30]);

/**
 * The reasons a list gives of each page, by its address.
 *
 * @param  array<string, Page>  $pages
 * @return array<string, list<AttentionReason>>
 */
function listedReasons(PagesAttention $attention, array $pages): array
{
    return array_map(
        static fn (Page $page): array => array_map(static fn (AttentionItem $item): AttentionReason => $item->reason, $attention->of($page->id)->items),
        $pages,
    );
}

/**
 * Pages of the tree with every point in Google a list shows, and pages Google does not show.
 *
 * @return array<string, Page>
 */
function pagesWithEveryPointInGoogle(): array
{
    return [
        '/' => Page::factory()->published()->at('/')->create(['title' => str_repeat('b', 80)]),
        '/teams' => Page::factory()->published()->withMeta('Onze teams')->at('/teams')->create(['title' => 'Onze teams']),
        '/locatie' => Page::factory()->published()->withMeta(str_repeat('a', 68), 'Waar we spelen.')->at('/locatie')->create(['title' => 'Locatie']),
        '/training' => Page::factory()->published()->withMeta(null, 'Wanneer we trainen.')->at('/training')->create(['title' => str_repeat('t', 50)]),
        '/over-ons' => Page::factory()->published()->withMeta('Over ons', str_repeat('c', 160))->at('/over-ons')->create(['title' => 'Over ons']),
        '/alles' => Page::factory()->published()->withMeta(str_repeat('a', 61))->at('/alles')->create(['title' => 'Alles']),
        '/contact' => Page::factory()->published()->withMeta('Contact', 'Bel ons.')->at('/contact')->create(['title' => 'Contact']),
        '/lid-worden' => Page::factory()->published()->withMeta(' contact ', 'Word lid.')->at('/lid-worden')->create(['title' => 'Lid worden']),
        '/geheim' => Page::factory()->published()->hidden()->withMeta(str_repeat('a', 68))->at('/geheim')->create(['title' => 'Geheim']),
        '/intern' => Page::factory()->published()->noindex()->withMeta('Contact')->at('/intern')->create(['title' => 'Intern']),
        '/concept' => Page::factory()->withMeta(str_repeat('a', 68))->at('/concept')->create(['title' => 'Concept']),
    ];
}

/**
 * Articles with every point in Google a list shows, and articles Google does not show.
 *
 * @return array<string, Page>
 */
function articlesWithEveryPointInGoogle(Page $overview): array
{
    useStripTypes();
    $article = static fn (): PageFactory => Page::factory()->article($overview);

    return [
        '/nieuws/open-dag' => $article()->published()->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'summary' => 'Kom kijken.']),
        '/nieuws/toernooi' => $article()->published()->withMeta(null, 'Een eigen omschrijving.')->at('/nieuws/toernooi')->create(['title' => 'Toernooi', 'summary' => null]),
        '/nieuws/verslag' => $article()->published()->at('/nieuws/verslag')
            ->withStrips([storedStrip('hero', ['intro' => 'Het verslag van een mooie dag met veel wedstrijden.'])])->create(['title' => 'Verslag', 'summary' => null]),
        '/nieuws/leeg' => $article()->published()->at('/nieuws/leeg')->create(['title' => 'Leeg', 'summary' => null]),
        '/nieuws/lang' => $article()->published()->at('/nieuws/lang')->create(['title' => str_repeat('d', 50), 'summary' => 'Kort.']),
        '/nieuws/omschrijving' => $article()->published()->withMeta(null, str_repeat('e', 160))->at('/nieuws/omschrijving')->create(['title' => 'Omschrijving', 'summary' => 'Kort.']),
        '/nieuws/uitslagen' => $article()->published()->withMeta('Uitslagen', 'De uitslagen.')->at('/nieuws/uitslagen')->create(['title' => 'Uitslagen', 'summary' => 'Kort.']),
        '/nieuws/uitslagen-jeugd' => $article()->published()->withMeta('uitslagen', 'De uitslagen van de jeugd.')->at('/nieuws/uitslagen-jeugd')->create(['title' => 'Uitslagen jeugd', 'summary' => 'Kort.']),
        '/nieuws/verborgen' => $article()->published()->hidden()->at('/nieuws/verborgen')->create(['title' => 'Verborgen', 'summary' => null]),
        '/nieuws/concept' => $article()->at('/nieuws/concept')->create(['title' => 'Concept bericht', 'summary' => null]),
    ];
}

it('gives every page of the tree its points in Google', function (): void {
    $pages = pagesWithEveryPointInGoogle();

    expect(listedReasons(ListAttentionByPage::run(), $pages))->toBe([
        '/' => [AttentionReason::MetaDescriptionMissing],
        '/teams' => [AttentionReason::MetaDescriptionMissing],
        '/locatie' => [AttentionReason::MetaTitleTooLong],
        '/training' => [AttentionReason::MetaTitleTooLong],
        '/over-ons' => [AttentionReason::MetaDescriptionTooLong],
        '/alles' => [AttentionReason::MetaDescriptionMissing, AttentionReason::MetaTitleTooLong],
        '/contact' => [AttentionReason::MetaTitleShared],
        '/lid-worden' => [AttentionReason::MetaTitleShared],
        '/geheim' => [],
        '/intern' => [],
        '/concept' => [],
    ]);
});

it('gives every article of a collection its points in Google', function (): void {
    $articles = articlesWithEveryPointInGoogle(newsOverview());

    expect(listedReasons(ListAttentionByPage::run('nieuws'), $articles))->toBe([
        '/nieuws/open-dag' => [],
        '/nieuws/toernooi' => [],
        '/nieuws/verslag' => [],
        '/nieuws/leeg' => [AttentionReason::MetaDescriptionMissing],
        '/nieuws/lang' => [AttentionReason::MetaTitleTooLong],
        '/nieuws/omschrijving' => [AttentionReason::MetaDescriptionTooLong],
        '/nieuws/uitslagen' => [AttentionReason::MetaTitleShared],
        '/nieuws/uitslagen-jeugd' => [AttentionReason::MetaTitleShared],
        '/nieuws/verborgen' => [],
        '/nieuws/concept' => [],
    ]);
});

it('gives every page and article in a list what its own screen gives a list', function (): void {
    $pages = pagesWithEveryPointInGoogle();
    $articles = articlesWithEveryPointInGoogle(newsOverview());
    $listed = [...listedReasons(ListAttentionByPage::run(), $pages), ...listedReasons(ListAttentionByPage::run('nieuws'), $articles)];

    $own = array_map(
        static fn (Page $page): array => array_map(
            static fn (AttentionItem $item): AttentionReason => $item->reason,
            ListPageAttention::run(Page::query()->findOrFail($page->id))->inLists()->items,
        ),
        [...$pages, ...$articles],
    );

    expect($own)->toBe($listed);
});
