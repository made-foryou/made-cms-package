<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\OpenNewsOverview;
use Made\CmsPackage\Content\Data\CategorySummary;
use Made\CmsPackage\Content\Data\ListedArticle;
use Made\CmsPackage\Content\Data\NewsSearch;
use Made\CmsPackage\Content\Data\PageSearchOption;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Tests\Fixtures\Collections\Valid\News;

beforeEach(function (): void {
    config(['app.url' => 'https://example.test', 'app.name' => 'TTV Merwestad']);
    useCollections();
});

/**
 * @param  list<ListedArticle>  $articles
 * @return list<string>
 */
function articleTitles(array $articles): array
{
    return array_map(static fn (ListedArticle $article): string => $article->title, $articles);
}

it('has neither an overview page nor articles before a page gets the overview type', function (): void {
    Page::factory()->published()->at('/over-ons')->create();

    $overview = OpenNewsOverview::run(new News, new NewsSearch);

    expect($overview->overviewPage)->toBeNull()
        ->and($overview->upcoming)->toBe([])
        ->and($overview->live)->toBe([])
        ->and($overview->total())->toBe(0);
});

it('names the overview page of the collection', function (): void {
    $page = newsOverview();

    expect(OpenNewsOverview::run(new News, new NewsSearch)->overviewPage?->id)->toBe($page->id);
});

it('lists what is not on the site yet: the planned articles by their moment, then the drafts last changed first', function (): void {
    $page = newsOverview();
    Page::factory()->article($page)->at('/nieuws/later')->scheduledAt(now()->addWeek())->create(['title' => 'Later']);
    Page::factory()->article($page)->at('/nieuws/oud')->create(['title' => 'Oud concept', 'updated_at' => now()->subWeek()]);
    Page::factory()->article($page)->at('/nieuws/eerst')->scheduledAt(now()->addDay())->create(['title' => 'Eerst']);
    Page::factory()->article($page)->at('/nieuws/nieuw')->create(['title' => 'Nieuw concept', 'updated_at' => now()->subHour()]);
    Page::factory()->article($page)->published()->at('/nieuws/live')->datedAt(now()->subDay())->create(['title' => 'Live']);

    expect(articleTitles(OpenNewsOverview::run(new News, new NewsSearch)->upcoming))
        ->toBe(['Eerst', 'Later', 'Nieuw concept', 'Oud concept']);
});

it('lists what is on the site newest first by the date of the article, then by id', function (): void {
    $page = newsOverview();
    $day = now()->subWeek()->startOfDay();
    Page::factory()->article($page)->published()->at('/nieuws/a')->datedAt($day)->create(['title' => 'A']);
    Page::factory()->article($page)->published()->at('/nieuws/b')->datedAt(now()->subDay())->create(['title' => 'B']);
    Page::factory()->article($page)->published()->at('/nieuws/c')->datedAt($day)->create(['title' => 'C']);
    Page::factory()->article($page)->published()->at('/nieuws/d')->datedAt(now()->subMonth())->create(['title' => 'D']);

    expect(articleTitles(OpenNewsOverview::run(new News, new NewsSearch)->live))->toBe(['B', 'C', 'A', 'D']);
});

it('lists the featured articles on the site apart, newest first, and leaves them out of the other live articles', function (): void {
    $page = newsOverview();
    Page::factory()->article($page)->published()->at('/nieuws/nieuw')->datedAt(now()->subDay())->create(['title' => 'Nieuw']);
    Page::factory()->article($page)->published()->featured()->at('/nieuws/oud')->datedAt(now()->subMonth())->create(['title' => 'Oud uitgelicht']);
    Page::factory()->article($page)->published()->featured()->at('/nieuws/recent')->datedAt(now()->subWeek())->create(['title' => 'Recent uitgelicht']);
    Page::factory()->article($page)->featured()->at('/nieuws/concept')->create(['title' => 'Concept uitgelicht']);

    $overview = OpenNewsOverview::run(new News, new NewsSearch);

    expect(articleTitles($overview->featured))->toBe(['Recent uitgelicht', 'Oud uitgelicht'])
        ->and(articleTitles($overview->live))->toBe(['Nieuw'])
        ->and(articleTitles($overview->upcoming))->toBe(['Concept uitgelicht'])
        ->and(articleTitles($overview->all()))->toBe(['Concept uitgelicht', 'Recent uitgelicht', 'Oud uitgelicht', 'Nieuw'])
        ->and($overview->total())->toBe(4)
        ->and(count($overview->inState(ArticleState::Live)))->toBe(3)
        ->and(articleTitles($overview->withFeatured()))->toBe(['Concept uitgelicht', 'Recent uitgelicht', 'Oud uitgelicht']);
});

it('keeps an article live while the publication of its draft is planned', function (): void {
    $page = newsOverview();
    Page::factory()->article($page)->published()->at('/nieuws/open-dag')->datedAt(now()->subDay())
        ->withDraft([storedStrip('hero', ['title' => 'Nieuw'])])->scheduledAt(now()->addDay())->create(['title' => 'Open dag']);

    $overview = OpenNewsOverview::run(new News, new NewsSearch);

    expect(articleTitles($overview->live))->toBe(['Open dag'])
        ->and($overview->upcoming)->toBe([])
        ->and($overview->live[0]->state)->toBe(ArticleState::Live)
        ->and($overview->live[0]->publishAt)->not->toBeNull();
});

it('keeps the deleted articles of the collection apart, most recently deleted first, without the pages of the tree', function (): void {
    $page = newsOverview();
    $this->travelTo(now()->subDays(2));
    DeletePage::run(Page::factory()->article($page)->at('/nieuws/eerder')->create(['title' => 'Eerder', 'slug' => 'eerder']));
    $this->travelBack();
    DeletePage::run(Page::factory()->article($page)->at('/nieuws/net')->create(['title' => '*Net* weg', 'slug' => 'net']));
    DeletePage::run(Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']));

    $deleted = OpenNewsOverview::run(new News, new NewsSearch)->deleted;

    expect(array_map(static fn ($article): array => [$article->title, $article->formerPath->value, $article->parentDeleted], $deleted->pages))
        ->toBe([['*Net* weg', '/nieuws/net', false], ['Eerder', '/nieuws/eerder', false]]);
});

it('says a deleted article cannot come back while no page lists the articles', function (): void {
    $page = newsOverview();
    DeletePage::run(Page::factory()->article($page)->at('/nieuws/weg')->create(['title' => 'Weg']));
    Page::query()->whereKey($page->id)->toBase()->update(['type' => null]);

    $deleted = OpenNewsOverview::run(new News, new NewsSearch)->deleted;

    expect($deleted->pages)->toHaveCount(1)
        ->and($deleted->pages[0]->parentDeleted)->toBeTrue();
});

it('leaves out the pages of the tree and the deleted articles', function (): void {
    $page = newsOverview();
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);
    DeletePage::run(Page::factory()->article($page)->at('/nieuws/weg')->create(['title' => 'Weg']));
    Page::factory()->article($page)->at('/nieuws/blijft')->create(['title' => 'Blijft']);

    $overview = OpenNewsOverview::run(new News, new NewsSearch);

    expect(articleTitles([...$overview->upcoming, ...$overview->live]))->toBe(['Blijft']);
});

it('gives the facts of an article that a row shows', function (): void {
    $this->freezeSecond();
    $page = newsOverview();
    $editor = Editor::factory()->create();
    $author = Editor::factory()->create();
    $photo = Media::factory()->create();
    $article = Page::factory()->article($page)->published()->at('/nieuws/open-dag')->datedAt(now()->subDay()->startOfSecond())
        ->byAuthor($author)->withPhoto($photo)->withDraft([storedStrip('hero', ['title' => 'Nieuw'])])
        ->create(['title' => 'Open *dag*', 'updated_by' => $editor->id]);

    $listed = OpenNewsOverview::run(new News, new NewsSearch)->live[0];

    expect($listed->id)->toBe($article->id)
        ->and($listed->title)->toBe('Open *dag*')
        ->and($listed->path?->value)->toBe('/nieuws/open-dag')
        ->and($listed->state)->toBe(ArticleState::Live)
        ->and($listed->takenOff)->toBeFalse()
        ->and($listed->hasDraft)->toBeTrue()
        ->and($listed->isEmpty)->toBeFalse()
        ->and($listed->datedAt?->equalTo(now()->subDay()->startOfSecond()))->toBeTrue()
        ->and($listed->authorId)->toBe($author->id)
        ->and($listed->updatedBy)->toBe($editor->id)
        ->and($listed->photoId)->toBe($photo->id)
        ->and($listed->featured)->toBeFalse()
        ->and($listed->categoryId)->toBeNull();
});

it('says which article not on the site was taken off it', function (): void {
    $page = newsOverview();
    $offline = Page::factory()->article($page)->at('/nieuws/toernooi')->datedAt(now()->subWeek())->create();
    Page::factory()->article($page)->at('/nieuws/jeugd')->create();

    $upcoming = OpenNewsOverview::run(new News, new NewsSearch)->upcoming;

    expect(array_map(static fn (ListedArticle $article): array => [$article->id === $offline->id, $article->takenOff], $upcoming))
        ->toEqualCanonicalizing([[true, true], [false, false]]);
});

it('counts the articles of every status over the whole collection, even a status without articles', function (): void {
    $page = newsOverview();
    Page::factory()->article($page)->published()->at('/nieuws/a')->datedAt(now()->subDay())->create();
    Page::factory()->article($page)->published()->at('/nieuws/b')->datedAt(now()->subDays(2))->create();
    Page::factory()->article($page)->at('/nieuws/c')->create();

    $overview = OpenNewsOverview::run(new News, new NewsSearch(states: [ArticleState::Draft]));

    expect(array_map(static fn (PageSearchOption $option): array => [$option->value, $option->pages], $overview->options))
        ->toBe([['live', 2], ['planned', 0], ['draft', 1]])
        ->and($overview->total())->toBe(3)
        ->and(count($overview->inState(ArticleState::Live)))->toBe(2);
});

it('counts the articles with changes in a draft and those that ask attention', function (): void {
    $page = newsOverview();
    Page::factory()->article($page)->published()->at('/nieuws/a')->datedAt(now()->subDay())->withMeta(null, 'Een omschrijving.')
        ->withDraft([storedStrip('hero', ['title' => 'Nieuw'])])->create(['title' => 'A']);
    Page::factory()->article($page)->published()->at('/nieuws/b')->datedAt(now()->subDays(2))->create(['title' => 'B']);
    Page::factory()->article($page)->at('/nieuws/c')->withDraft([storedStrip('hero', ['title' => 'Concept'])])->create(['title' => 'C']);

    $overview = OpenNewsOverview::run(new News, new NewsSearch);

    expect(articleTitles($overview->withChanges()))->toBe(['C', 'A'])
        ->and(articleTitles($overview->withAttention()))->toBe(['B']);
});

it('finds nothing while the search is empty', function (): void {
    $page = newsOverview();
    Page::factory()->article($page)->at('/nieuws/a')->create();

    expect(OpenNewsOverview::run(new News, new NewsSearch)->found)->toBe([]);
});

it('finds the articles of the ticked statuses, what is not on the site first', function (): void {
    $page = newsOverview();
    Page::factory()->article($page)->published()->at('/nieuws/live')->datedAt(now()->subDay())->create(['title' => 'Live']);
    Page::factory()->article($page)->at('/nieuws/concept')->create(['title' => 'Concept']);
    Page::factory()->article($page)->at('/nieuws/gepland')->scheduledAt(now()->addDay())->create(['title' => 'Gepland']);

    $overview = OpenNewsOverview::run(new News, new NewsSearch(states: [ArticleState::Live, ArticleState::Draft]));

    expect(articleTitles($overview->found))->toBe(['Concept', 'Live']);
});

it('finds the articles that hold a text in their title or their address, whatever the capitals', function (): void {
    $page = newsOverview();
    Page::factory()->article($page)->published()->at('/nieuws/open-dag')->datedAt(now()->subDay())->create(['title' => 'Veertig bezoekers']);
    Page::factory()->article($page)->published()->at('/nieuws/kamp')->datedAt(now()->subDays(2))->create(['title' => 'Jeugdkamp: de OPEN avond']);
    Page::factory()->article($page)->published()->at('/nieuws/zomer')->datedAt(now()->subDays(3))->create(['title' => 'Zomer']);

    expect(articleTitles(OpenNewsOverview::run(new News, new NewsSearch(text: 'open'))->found))
        ->toBe(['Veertig bezoekers', 'Jeugdkamp: de OPEN avond']);
});

it('finds the articles that ask attention or have changes in a draft, every switch at once', function (): void {
    $page = newsOverview();
    Page::factory()->article($page)->published()->at('/nieuws/a')->datedAt(now()->subDay())
        ->withDraft([storedStrip('hero', ['title' => 'Nieuw'])])->create(['title' => 'Aandacht en concept']);
    Page::factory()->article($page)->published()->at('/nieuws/b')->datedAt(now()->subDays(2))->create(['title' => 'Alleen aandacht']);
    Page::factory()->article($page)->published()->at('/nieuws/c')->datedAt(now()->subDays(3))->withMeta(null, 'Een omschrijving.')
        ->withDraft([storedStrip('hero', ['title' => 'Nieuw'])])->create(['title' => 'Alleen concept']);

    expect(articleTitles(OpenNewsOverview::run(new News, new NewsSearch(attention: true))->found))->toBe(['Aandacht en concept', 'Alleen aandacht'])
        ->and(articleTitles(OpenNewsOverview::run(new News, new NewsSearch(changes: true))->found))->toBe(['Aandacht en concept', 'Alleen concept'])
        ->and(articleTitles(OpenNewsOverview::run(new News, new NewsSearch(attention: true, changes: true))->found))->toBe(['Aandacht en concept']);
});

it('finds the featured articles, also those not on the site yet, in the order of the groups', function (): void {
    $page = newsOverview();
    Page::factory()->article($page)->published()->at('/nieuws/nieuw')->datedAt(now()->subDay())->create(['title' => 'Nieuw']);
    Page::factory()->article($page)->published()->featured()->at('/nieuws/live')->datedAt(now()->subWeek())->create(['title' => 'Live uitgelicht']);
    Page::factory()->article($page)->featured()->at('/nieuws/concept')->create(['title' => 'Concept uitgelicht']);

    $overview = OpenNewsOverview::run(new News, new NewsSearch(featured: true));

    expect(articleTitles($overview->found))->toBe(['Concept uitgelicht', 'Live uitgelicht'])
        ->and($overview->search->featured)->toBeTrue();
});

it('applies the statuses of the search each once, in the order of the options', function (): void {
    newsOverview();

    $search = OpenNewsOverview::run(new News, new NewsSearch(states: [ArticleState::Draft, ArticleState::Live, ArticleState::Draft]))->search;

    expect($search->states)->toBe([ArticleState::Live, ArticleState::Draft]);
});

it('names every editor a row of the screen may name: the authors and who changed an article last', function (): void {
    $page = newsOverview();
    $author = Editor::factory()->create();
    $editor = Editor::factory()->create();
    Page::factory()->article($page)->published()->at('/nieuws/a')->datedAt(now()->subDay())->byAuthor($author)->create(['updated_by' => $editor->id]);
    Page::factory()->article($page)->at('/nieuws/b')->byAuthor($author)->create(['updated_by' => null]);
    $writer = Editor::factory()->create();
    Page::factory()->article($page)->published()->featured()->at('/nieuws/c')->datedAt(now()->subDays(2))->byAuthor($writer)->create(['updated_by' => null]);

    expect(OpenNewsOverview::run(new News, new NewsSearch)->editors())->toEqualCanonicalizing([$author->id, $editor->id, $writer->id]);
});

it('holds the categories of the news in their own order, without those of another collection', function (): void {
    $overview = newsOverview();
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    Category::factory()->named('Agenda')->inCollection('agenda')->create();
    Page::factory()->article($overview)->inCategory($youth)->create();

    $categories = OpenNewsOverview::run(new News, new NewsSearch)->categories;

    expect(array_map(static fn (CategorySummary $category): array => [$category->name, $category->articles], $categories->all))
        ->toBe([['Clubnieuws', 0], ['Jeugd', 1]]);
});

it('gives the category of an article', function (): void {
    $page = newsOverview();
    $youth = Category::factory()->named('Jeugd')->create();
    Page::factory()->article($page)->inCategory($youth)->at('/nieuws/kamp')->create();

    expect(OpenNewsOverview::run(new News, new NewsSearch)->upcoming[0]->categoryId)->toBe($youth->id);
});

it('counts the articles of every category in their order, and those without one last while there are any', function (): void {
    $page = newsOverview();
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    Page::factory()->article($page)->inCategory($youth)->count(2)->sequence(['slug' => 'a'], ['slug' => 'b'])->create();

    $options = static fn (): array => array_map(
        static fn (PageSearchOption $option): array => [$option->value, $option->pages],
        OpenNewsOverview::run(new News, new NewsSearch)->categoryOptions,
    );

    expect($options())->toBe([['clubnieuws', 0], ['jeugd', 2]]);

    Page::factory()->article($page)->at('/nieuws/zonder')->create();

    expect($options())->toBe([['clubnieuws', 0], ['jeugd', 2], [NewsSearch::NO_CATEGORY, 1]]);
});

it('offers no category to filter on without categories', function (): void {
    $page = newsOverview();
    Page::factory()->article($page)->at('/nieuws/zonder')->create();

    expect(OpenNewsOverview::run(new News, new NewsSearch)->categoryOptions)->toBe([]);
});

it('finds the articles of the ticked categories, or without one', function (): void {
    $page = newsOverview();
    $youth = Category::factory()->named('Jeugd')->atPosition(0)->create();
    $club = Category::factory()->named('Clubnieuws')->atPosition(1)->create();
    Page::factory()->article($page)->published()->inCategory($youth)->at('/nieuws/kamp')->datedAt(now()->subDay())->create(['title' => 'Kamp']);
    Page::factory()->article($page)->published()->inCategory($club)->at('/nieuws/ledenavond')->datedAt(now()->subDays(2))->create(['title' => 'Ledenavond']);
    Page::factory()->article($page)->published()->at('/nieuws/zomer')->datedAt(now()->subDays(3))->create(['title' => 'Zomer']);

    $found = static fn (array $categories): array => articleTitles(OpenNewsOverview::run(new News, new NewsSearch(categories: $categories))->found);

    expect($found(['jeugd']))->toBe(['Kamp'])
        ->and($found([NewsSearch::NO_CATEGORY]))->toBe(['Zomer'])
        ->and($found(['clubnieuws', NewsSearch::NO_CATEGORY]))->toBe(['Ledenavond', 'Zomer']);
});

it('finds the articles whose category holds the text, whatever the capitals', function (): void {
    $page = newsOverview();
    $youth = Category::factory()->named('Jeugd')->create();
    Page::factory()->article($page)->published()->inCategory($youth)->at('/nieuws/kamp')->datedAt(now()->subDay())->create(['title' => 'Kamp']);
    Page::factory()->article($page)->published()->at('/nieuws/zomer')->datedAt(now()->subDays(2))->create(['title' => 'Zomer']);

    expect(articleTitles(OpenNewsOverview::run(new News, new NewsSearch(text: 'JEUGD'))->found))->toBe(['Kamp']);
});

it('applies the categories of the search each once in the order of the options, leaving out what is none', function (): void {
    newsOverview();
    Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    Category::factory()->named('Jeugd')->atPosition(1)->create();

    $search = OpenNewsOverview::run(new News, new NewsSearch(categories: ['jeugd', 'weg', 'clubnieuws', 'jeugd', NewsSearch::NO_CATEGORY]))->search;

    expect($search->categories)->toBe(['clubnieuws', 'jeugd'])
        ->and(OpenNewsOverview::run(new News, new NewsSearch(categories: ['weg']))->search->isFiltered())->toBeFalse();
});
