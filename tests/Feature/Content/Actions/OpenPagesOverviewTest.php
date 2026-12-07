<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\OpenPagesOverview;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PageSearch;
use Made\CmsPackage\Content\Data\PageSearchOption;
use Made\CmsPackage\Content\Data\PagesOverview;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\PageFacet;
use Made\CmsPackage\Content\Enums\PageFilter;
use Made\CmsPackage\Content\Enums\PageState;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Tag;

beforeEach(function (): void {
    config(['app.url' => 'https://example.test', 'app.name' => 'TTV Merwestad']);

    // Published pages Google shows have a description, so only what a test sets asks for attention.
    $home = Page::factory()->atPosition(0)->published()->withMeta(null, 'Welkom.')->withStrips([storedStrip()])->at('/')->create(['title' => 'Home', 'slug' => '']);
    $about = Page::factory()->atPosition(1)->published()->withMeta(null, 'Wie we zijn.')->withStrips([storedStrip()])->withDraft([])->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    $teams = Page::factory()->atPosition(2)->published()->withStrips([storedStrip()])->at('/teams')->create(['title' => 'Onze teams', 'slug' => 'teams']);
    Page::factory()->under($teams)->atPosition(0)->published()->withMeta(null, 'Het eerste.')->withStrips([storedStrip()])->at('/teams/merwestad-1')->create(['title' => 'Merwestad 1', 'slug' => 'merwestad-1']);
    Page::factory()->atPosition(3)->at('/jeugd')->create(['title' => 'Jeugd', 'slug' => 'jeugd']);
    Page::factory()->atPosition(4)->published()->hidden()->withStrips([storedStrip()])->at('/privacy')->create(['title' => 'Privacy', 'slug' => 'privacy']);
    Page::factory()->atPosition(5)->published()->inMenu(false)->withMeta(null, 'Bel ons.')->withStrips([storedStrip()])->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);

    $this->ids = Page::query()->pluck('id', 'title')->all();
});

/**
 * @param  list<PageNode>  $nodes
 * @return list<string>
 */
function titlesOf(array $nodes): array
{
    return array_map(static fn (PageNode $node): string => $node->title, $nodes);
}

it('counts every filter over the whole site', function (): void {
    $overview = OpenPagesOverview::run(new PageSearch);

    expect($overview->count(PageFilter::All))->toBe(7)
        ->and($overview->count(PageFilter::Live))->toBe(5)
        ->and($overview->count(PageFilter::Draft))->toBe(2)
        ->and($overview->count(PageFilter::Attention))->toBe(1)
        ->and($overview->count(PageFilter::Hidden))->toBe(1);
});

it('gives the pages of a filter in menu order, for the cards', function (): void {
    $overview = OpenPagesOverview::run(new PageSearch);

    expect(titlesOf($overview->inFilter(PageFilter::Draft)))->toBe(['Over ons', 'Jeugd'])
        ->and(titlesOf($overview->inFilter(PageFilter::Hidden)))->toBe(['Privacy'])
        ->and($overview->attention->reasons())->toBe([AttentionReason::MetaDescriptionMissing]);
});

it('counts the pages in the menu of the site', function (): void {
    expect(OpenPagesOverview::run(new PageSearch)->inSiteMenu)->toBe(4);
});

it('counts a page the site shows in another menu once, and gives the pages of the other menus', function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);

    foreach (['Contact', 'Home', 'Privacy', 'Jeugd'] as $position => $title) {
        MenuItem::factory()->create(['menu' => 'footer', 'page_id' => $this->ids[$title], 'position' => $position]);
    }

    $overview = OpenPagesOverview::run(new PageSearch);

    expect($overview->inSiteMenu)->toBe(5)
        ->and($overview->menus->pagesIn('footer'))->toBe([$this->ids['Contact'], $this->ids['Home'], $this->ids['Privacy'], $this->ids['Jeugd']]);
});

it('finds every page in menu order without a search or a filter', function (): void {
    $overview = OpenPagesOverview::run(new PageSearch);

    expect($overview->search->isFiltered())->toBeFalse()
        ->and(titlesOf($overview->found))->toBe(['Home', 'Over ons', 'Onze teams', 'Merwestad 1', 'Jeugd', 'Privacy', 'Contact'])
        ->and($overview->tree->flatten())->toHaveCount(7);
});

it('finds only the pages of a filter', function (): void {
    $overview = OpenPagesOverview::run(new PageSearch(filters: [PageFilter::Draft]));

    expect(titlesOf($overview->found))->toBe(['Over ons', 'Jeugd'])
        ->and($overview->search->isFiltered())->toBeTrue();
});

it('finds a page by its name or its address whatever the capitals, without the page above it', function (string $text): void {
    expect(titlesOf(OpenPagesOverview::run(new PageSearch(text: $text))->found))->toBe(['Merwestad 1']);
})->with(['name' => ['MERWESTAD'], 'address' => ['teams/merwestad']]);

it('finds a page by the name of one of its tags, whatever the capitals', function (): void {
    Page::query()->findOrFail($this->ids['Merwestad 1'])->pageTags()->create(['tag_id' => Tag::factory()->named('Competitie')->create()->id]);
    Page::query()->findOrFail($this->ids['Jeugd'])->pageTags()->create(['tag_id' => Tag::factory()->named('Nakijken')->create()->id]);

    $overview = OpenPagesOverview::run(new PageSearch(text: 'COMPETITIE'));

    expect(titlesOf($overview->found))->toBe(['Merwestad 1'])
        ->and($overview->tags->namesOf($this->ids['Merwestad 1']))->toBe(['Competitie']);
});

it('searches within a filter', function (): void {
    $overview = OpenPagesOverview::run(new PageSearch(text: 'o', filters: [PageFilter::Draft]));

    expect(titlesOf($overview->found))->toBe(['Over ons']);
});

it('leaves the counts and the cards alone while it searches', function (): void {
    $overview = OpenPagesOverview::run(new PageSearch(text: 'jeugd', filters: [PageFilter::Live]));

    expect($overview->found)->toBe([])
        ->and($overview->count(PageFilter::All))->toBe(7)
        ->and(titlesOf($overview->inFilter(PageFilter::Draft)))->toBe(['Over ons', 'Jeugd']);
});

it('never lets an empty page stand out as asking for attention', function (): void {
    $overview = OpenPagesOverview::run(new PageSearch(filters: [PageFilter::Attention]));

    expect(titlesOf($overview->found))->toBe(['Onze teams'])
        ->and($overview->attention->of($this->ids['Jeugd'])->isEmpty())->toBeTrue();
});

/**
 * The titles of the pages a search finds, in the order of the tree.
 *
 * @return list<string>
 */
function foundTitles(PagesOverview $overview): array
{
    return titlesOf($overview->found);
}

/**
 * The options of a list of the search with their number of pages over the whole site, as "value:pages".
 *
 * @return list<string>
 */
function optionCounts(PagesOverview $overview, PageFacet $facet): array
{
    return array_map(static fn (PageSearchOption $option): string => $option->value.':'.$option->pages, $overview->options($facet));
}

describe('combining filters', function (): void {
    beforeEach(function (): void {
        config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'topbalk' => 'Topbalk']]);
        usePageTypes();

        MenuItem::factory()->create(['menu' => 'footer', 'page_id' => $this->ids['Contact'], 'position' => 0]);
        MenuItem::factory()->create(['menu' => 'footer', 'page_id' => $this->ids['Home'], 'position' => 1]);

        Page::query()->whereKey($this->ids['Onze teams'])->update(['type' => 'team']);
        Page::query()->whereKey($this->ids['Merwestad 1'])->update(['type' => 'team']);
        Page::query()->whereKey($this->ids['Jeugd'])->update(['type' => 'landing']);

        $this->actie = Tag::factory()->named('Actie')->create();
        $this->nakijken = Tag::factory()->named('Nakijken')->create();

        foreach (['Over ons' => [$this->actie], 'Jeugd' => [$this->actie, $this->nakijken], 'Contact' => [$this->nakijken]] as $title => $tags) {
            foreach ($tags as $tag) {
                Page::query()->findOrFail($this->ids[$title])->pageTags()->create(['tag_id' => $tag->id]);
            }
        }
    });

    it('finds the pages that answer to one of the choices within a list', function (): void {
        expect(foundTitles(OpenPagesOverview::run(new PageSearch(states: [PageState::Draft, PageState::Hidden]))))->toBe(['Jeugd', 'Privacy'])
            ->and(foundTitles(OpenPagesOverview::run(new PageSearch(menus: ['footer', PageSearch::NO_MENU]))))->toBe(['Home', 'Contact'])
            ->and(foundTitles(OpenPagesOverview::run(new PageSearch(types: ['team', 'landing']))))->toBe(['Onze teams', 'Merwestad 1', 'Jeugd'])
            ->and(foundTitles(OpenPagesOverview::run(new PageSearch(tags: [$this->actie->id, $this->nakijken->id]))))->toBe(['Over ons', 'Jeugd', 'Contact']);
    });

    it('finds the pages that answer to every list at once', function (): void {
        expect(foundTitles(OpenPagesOverview::run(new PageSearch(states: [PageState::Live], tags: [$this->nakijken->id]))))->toBe(['Contact'])
            ->and(foundTitles(OpenPagesOverview::run(new PageSearch(menus: ['main'], tags: [$this->actie->id], types: [PageSearch::NO_TYPE]))))->toBe(['Over ons'])
            ->and(foundTitles(OpenPagesOverview::run(new PageSearch(states: [PageState::Live], menus: ['topbalk']))))->toBe([]);
    });

    it('finds an ordinary page next to a page type', function (): void {
        expect(foundTitles(OpenPagesOverview::run(new PageSearch(types: ['landing', PageSearch::NO_TYPE]))))->toBe(['Home', 'Over ons', 'Jeugd', 'Privacy', 'Contact']);
    });

    it('finds the pages with something to publish, or asking for attention, with the other lists', function (): void {
        expect(foundTitles(OpenPagesOverview::run(new PageSearch(filters: [PageFilter::Draft]))))->toBe(['Over ons', 'Jeugd'])
            ->and(foundTitles(OpenPagesOverview::run(new PageSearch(filters: [PageFilter::Draft], states: [PageState::Live]))))->toBe(['Over ons'])
            ->and(foundTitles(OpenPagesOverview::run(new PageSearch(filters: [PageFilter::Attention]))))->toBe(['Onze teams'])
            ->and(foundTitles(OpenPagesOverview::run(new PageSearch(filters: [PageFilter::Attention, PageFilter::Draft]))))->toBe([]);
    });

    it('searches the text within the lists, and finds a page without the pages above it', function (): void {
        expect(foundTitles(OpenPagesOverview::run(new PageSearch(text: 'merwestad'))))->toBe(['Merwestad 1'])
            ->and(foundTitles(OpenPagesOverview::run(new PageSearch(text: 'o', tags: [$this->actie->id]))))->toBe(['Over ons']);
    });

    it('counts every option over the whole site, whatever the search, and offers the options without pages too', function (): void {
        $overview = OpenPagesOverview::run(new PageSearch(text: 'merwestad', states: [PageState::Draft]));

        expect(optionCounts($overview, PageFacet::Status))->toBe(['live:5', 'draft:1', 'hidden:1'])
            ->and(optionCounts($overview, PageFacet::Menu))->toBe(['main:6', 'footer:2', 'topbalk:0', 'no_menu:0'])
            ->and(optionCounts($overview, PageFacet::Type))->toBe(['no_type:4', 'landing:1', 'team:2'])
            ->and(optionCounts($overview, PageFacet::Tags))->toBe([$this->actie->id.':2', $this->nakijken->id.':2']);
    });

    it('offers a page type the site no longer has while a page still has it, and finds that page', function (): void {
        Page::query()->whereKey($this->ids['Contact'])->update(['type' => 'actiepagina']);

        $overview = OpenPagesOverview::run(new PageSearch(types: ['actiepagina']));

        expect(optionCounts($overview, PageFacet::Type))->toBe(['no_type:3', 'landing:1', 'team:2', 'actiepagina:1'])
            ->and(foundTitles($overview))->toBe(['Contact']);
    });

    it('leaves out what the site does not know, keeps each choice once and in the order of the options', function (): void {
        $gone = Page::factory()->withTags('Archief')->create(['title' => 'Oud']);
        $archief = Tag::query()->where('name', 'Archief')->firstOrFail();
        $gone->delete();

        $overview = OpenPagesOverview::run(new PageSearch(
            filters: [PageFilter::All, PageFilter::Draft, PageFilter::Draft],
            states: [PageState::Hidden, PageState::Live, PageState::Hidden],
            menus: ['zijbalk', 'footer', 'main', 'footer'],
            types: ['onbekend', 'team'],
            tags: [$archief->id, $this->nakijken->id, $this->actie->id],
        ));

        expect($overview->search->filters)->toBe([PageFilter::Draft])
            ->and($overview->search->states)->toBe([PageState::Live, PageState::Hidden])
            ->and($overview->search->menus)->toBe(['main', 'footer'])
            ->and($overview->search->types)->toBe(['team'])
            ->and($overview->search->tags)->toBe([$this->actie->id, $this->nakijken->id]);
    });

    it('shows every page when nothing it is asked for is known', function (): void {
        $overview = OpenPagesOverview::run(new PageSearch(filters: [PageFilter::All], menus: ['zijbalk'], types: ['onbekend'], tags: [999999]));

        expect($overview->search->isFiltered())->toBeFalse()
            ->and(foundTitles($overview))->toBe(['Home', 'Over ons', 'Onze teams', 'Merwestad 1', 'Jeugd', 'Privacy', 'Contact']);
    });
});

it('counts and finds no article of a collection', function (): void {
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create(['title' => 'Open dag']);
    $pages = OpenPagesOverview::run(new PageSearch);

    expect(array_map(static fn (PageNode $node): int => $node->id, $pages->tree->flatten()))->toContain($overview->id)->not->toContain($article->id)
        ->and($pages->count(PageFilter::All))->toBe(count($pages->tree->flatten()))
        ->and(OpenPagesOverview::run(new PageSearch(text: 'open dag'))->found)->toBe([]);
});
