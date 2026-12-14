<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Tests\Fixtures\Collections\InlineCollection;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    Storage::fake('public');
    $this->travelTo(CarbonImmutable::parse('2026-10-20 10:00:00'));
});

function newsScreen(string $query = '', Role $role = Role::ContentManager): string
{
    return (string) test()->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')
        ->get('made-cms/news'.$query)
        ->assertOk()
        ->getContent();
}

/**
 * The row of an article, from its opening tag to its end.
 */
function articleRow(string $html, Page $article): string
{
    return str($html)->after('id="made-cms-bericht-'.$article->id.'"')->before('</li>')->value();
}

/**
 * The titles of the rows of a part of the screen, in their order.
 *
 * @return list<string>
 */
function articleTitlesIn(string $html): array
{
    preg_match_all('/<a class="boomrij-naam" id="made-cms-bericht-\d+-titel" href="[^"]*">([^<]*)<\/a>/', $html, $matches);

    return $matches[1];
}

/**
 * A live article with a description for Google, so it asks no attention.
 */
function liveArticle(Page $overview, string $slug, string $title, CarbonImmutable $dated): Page
{
    return Page::factory()->article($overview)->published()->at('/nieuws/'.$slug)->datedAt($dated)
        ->withMeta(null, 'Een omschrijving voor Google.')
        ->create(['title' => $title, 'slug' => $slug]);
}

it('opens the news screen at its own address', function (): void {
    expect(route('made-cms-package.screens.news', [], false))->toBe('/made-cms/news');
});

it('opens for the roles that open the news screen, and for no other', function (Role $role): void {
    useCollections();
    $response = $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')->get('made-cms/news');

    if (in_array(Screen::News, $role->screens(), true)) {
        $response->assertOk()->assertSee('<h1 id="made-cms-titel">Nieuws</h1>', false)->assertDontSee('wordt nog gebouwd');
    } else {
        $response->assertForbidden();
    }
})->with(Role::cases());

it('sends a guest to the login page', function (): void {
    useCollections();

    $this->get('made-cms/news')->assertRedirect(route('made-cms-package.login'));
});

it('is never stored by a cache, framed or indexed', function (): void {
    useCollections();
    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms/news')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    expect($response->headers->getCacheControlDirective('no-store'))->toBeTrue();
});

it('says the screen is still coming while the site has no news', function (): void {
    expect(newsScreen())->toContain('Dit onderdeel van het CMS wordt nog gebouwd.')
        ->not->toContain('Alle berichten');
});

it('marks the screen in the menu, without a number', function (): void {
    useCollections();
    $overview = newsOverview();
    Page::factory()->article($overview)->at('/nieuws/concept')->create();

    $html = newsScreen();

    expect($html)->toContain('href="/made-cms/news" aria-current="page"')
        ->and(str($html)->after('href="/made-cms/news" aria-current="page"')->before('</a>')->value())->not->toMatch('/\d/');
});

describe('before a page lists the articles', function (): void {
    it('says how to get that page: a new page with its type chosen, or a page that exists', function (): void {
        useCollections();

        expect(newsScreen())
            ->toContain('Eerst een pagina voor je nieuws')
            ->toContain('Die pagina heeft de soort Nieuwsoverzicht.')
            ->toContain('<a class="knop" href="/made-cms/pages/new?type=nieuwsoverzicht">Nieuwe pagina</a>')
            ->toContain('<a class="tekstlink" href="/made-cms/pages">Naar Pagina’s</a>')
            ->toContain('Alle berichten van je site, het nieuwste bovenaan. De tekst schrijf je op de site zelf')
            ->not->toContain('Nieuws op de site')
            ->not->toContain('Nieuw bericht')
            ->not->toContain('Alle berichten</h2>')
            ->not->toContain('pages.js');
    });

    it('still lists the articles that lost their page', function (): void {
        useCollections();
        $overview = newsOverview();
        Page::factory()->article($overview)->at('/nieuws/los')->create(['title' => 'Los bericht']);
        $overview->update(['type' => null]);

        expect(newsScreen())->toContain('Eerst een pagina voor je nieuws')
            ->toContain('Los bericht')
            ->toContain('Het nieuwste bovenaan.</p>');
    });
});

it('links to the news on the site once its page is published, and says there are no articles yet', function (): void {
    useCollections();
    newsOverview();

    expect(newsScreen())
        ->toContain('Wat je publiceert, staat vanzelf op /nieuws.')
        ->toContain('href="/nieuws" target="_blank" rel="noopener" aria-label="Nieuws op de site, /nieuws, opent in een nieuw tabblad">Nieuws op de site')
        ->toContain('Er zijn nog geen berichten.')
        ->not->toContain('Eerst een pagina voor je nieuws')
        ->not->toContain('data-pages-filters')
        ->not->toContain('pages.js');
});

it('offers to set up categories while there are none, and to manage them once there are', function (): void {
    useCollections();
    newsOverview();

    expect(newsScreen())->toContain('href="/made-cms/news/categories">Categorieën instellen <span aria-hidden="true">→</span></a>')
        ->not->toContain('Categorieën beheren');

    Category::factory()->named('Jeugd')->create();

    expect(newsScreen())->toContain('href="/made-cms/news/categories">Categorieën beheren <span aria-hidden="true">→</span></a>')
        ->not->toContain('Categorieën instellen');
});

it('manages the categories from the window Categorie once there are articles, not beside the heading', function (): void {
    useCollections();
    Page::factory()->article(newsOverview())->at('/nieuws/kamp')->create();
    Category::factory()->named('Jeugd')->create();

    $html = newsScreen();

    expect(str($html)->after('data-filter-popover="category"')->before('</details>')->value())
        ->toContain('<a class="tekstlink klein" href="/made-cms/news/categories">Categorieën beheren</a>')
        ->and(str($html)->after('<h2 id="made-cms-alle">')->before('</div>')->value())->not->toContain('Categorieën beheren');
});

it('offers a new article once a page lists the articles, also while that page is a draft', function (): void {
    useCollections();
    Page::factory()->at('/nieuws')->create(['title' => 'Nieuws', 'slug' => 'nieuws', 'type' => 'nieuwsoverzicht']);

    expect(newsScreen())->toContain('<a class="knop" href="/made-cms/news/new">Nieuw bericht</a>')
        ->toContain('hier maak je berichten aan en zie je hoe ze ervoor staan.');
});

it('leaves out the link to the site while the page of the news is a draft', function (): void {
    useCollections();
    Page::factory()->at('/nieuws')->create(['title' => 'Nieuws', 'slug' => 'nieuws', 'type' => 'nieuwsoverzicht']);

    expect(newsScreen())->toContain('staat vanzelf op /nieuws.')
        ->not->toContain('Nieuws op de site');
});

describe('with articles', function (): void {
    beforeEach(function (): void {
        useCollections();
        $this->overview = newsOverview();
        $this->author = Editor::factory()->create(['name' => 'Marieke de Vries']);
        $this->changer = Editor::factory()->create(['name' => 'Joost Bakker']);

        $this->open = liveArticle($this->overview, 'open-dag', '*Open* dag op 2 november', CarbonImmutable::parse('2026-10-15 12:00'));
        $this->open->update(['author_id' => $this->author->id, 'photo_id' => Media::factory()->create()->id]);
        $this->clubkampioen = Page::factory()->article($this->overview)->published()->at('/nieuws/clubkampioen')
            ->datedAt(CarbonImmutable::parse('2026-10-02 12:00'))->withDraft([storedStrip('hero')])
            ->create(['title' => 'Clubkampioen 2026', 'slug' => 'clubkampioen']);
        $this->planned = Page::factory()->article($this->overview)->at('/nieuws/najaar')
            ->scheduledAt(CarbonImmutable::parse('2026-11-01 09:00'))->withDraft([storedStrip('hero')])
            ->create(['title' => 'Najaarscompetitie', 'slug' => 'najaar', 'updated_by' => $this->changer->id]);
        $this->draft = Page::factory()->article($this->overview)->at('/nieuws/jeugd')
            ->create(['title' => 'Jeugdtraining', 'slug' => 'jeugd', 'updated_at' => CarbonImmutable::parse('2026-10-19 08:00')]);
    });

    it('shows how the news stands in four cards', function (): void {
        $cards = str(newsScreen())->after('<section class="stand" aria-label="Stand van zaken" data-swap="cards">')->before('</section>')->value();

        expect($cards)
            ->toContain('<span class="standkaart-getal">2</span>')
            ->toContain('berichten live')
            ->toContain('het laatste op 15 oktober')
            ->toContain('ingepland')
            ->toContain('verschijnt op 1 november om 09:00')
            ->toContain('met wijzigingen in concept')
            ->toContain('1 nog nooit gepubliceerd, 1 live met wijzigingen')
            ->toContain('vraagt aandacht')
            ->toContain('samenvatting en tekst leeg');
    });

    it('lists what is not on the site yet and what is, each in its own group that remembers whether it is open', function (): void {
        $html = newsScreen();
        $upcoming = str($html)->after('data-block="news_upcoming"')->before('</section>')->value();
        $live = str($html)->after('data-block="news_live"')->before('</section>')->value();

        expect($upcoming)->toContain('Nog niet op de site')
            ->toContain('Wat klaarstaat en waar je aan werkt. Bezoekers zien dit nog niet.')
            ->toContain('<details class="menublok-klap" open data-block-toggle>')
            ->and(articleTitlesIn($upcoming))->toBe(['Najaarscompetitie', 'Jeugdtraining'])
            ->and($live)->toContain('Op de site')
            ->toContain('Het nieuwste bovenaan, zoals op /nieuws.')
            ->and(articleTitlesIn($live))->toBe(['Open dag op 2 november', 'Clubkampioen 2026'])
            ->and($html)->toContain('<section class="blok" aria-labelledby="made-cms-alle" data-pages data-config="{}">')
            ->toContain('/made-cms/launcher/pages.js');
    });

    it('puts the featured articles on the site in a group of their own, and the other live articles under Verder op de site', function (): void {
        expect(newsScreen())->not->toContain('data-block="news_featured"');

        $this->clubkampioen->forceFill(['featured' => true])->save();
        $this->draft->forceFill(['featured' => true])->save();
        $html = newsScreen();
        $featured = str($html)->after('data-block="news_featured"')->before('</section>')->value();
        $live = str($html)->after('data-block="news_live"')->before('</section>')->value();

        expect(strpos($html, 'data-block="news_upcoming"'))->toBeLessThan((int) strpos($html, 'data-block="news_featured"'))
            ->and(strpos($html, 'data-block="news_featured"'))->toBeLessThan((int) strpos($html, 'data-block="news_live"'))
            ->and($featured)->toContain('<span class="menublok-naam" id="made-cms-news-featured-naam">Uitgelicht</span>')
            ->toContain('<p class="menublok-hint">Staan altijd bovenaan op /nieuws, boven nieuwere berichten.</p>')
            ->not->toContain('class="berichtrij-uit"')
            ->and(articleTitlesIn($featured))->toBe(['Clubkampioen 2026'])
            ->and($live)->toContain('Verder op de site')
            ->toContain('<p class="menublok-hint">Daaronder het nieuwste bovenaan.</p>')
            ->and(articleTitlesIn($live))->toBe(['Open dag op 2 november'])
            ->and(articleRow($html, $this->draft))->toContain('<span class="berichtrij-uit">Wordt uitgelicht</span>');
    });

    it('warns that the newest news sinks away once more than three articles are featured', function (): void {
        foreach ([1, 2, 3] as $day) {
            liveArticle($this->overview, 'uit-'.$day, 'Uitgelicht '.$day, CarbonImmutable::parse('2026-09-0'.$day.' 12:00'))
                ->forceFill(['featured' => true])->save();
        }
        $warning = '<p class="menublok-hint"><span class="boomrij-stip" aria-hidden="true"></span>Met meer dan drie uitgelichte berichten zakt het nieuwste nieuws ver weg.</p>';

        expect(newsScreen())->not->toContain($warning);

        $this->open->forceFill(['featured' => true])->save();

        expect(newsScreen())->toContain($warning);
    });

    it('offers a star on every row that features the article or takes it off, carrying the search along', function (): void {
        $this->clubkampioen->forceFill(['featured' => true])->save();
        $html = newsScreen('?status[]=live&shown=100');
        $open = articleRow($html, $this->open);
        $club = articleRow($html, $this->clubkampioen);

        expect($open)->toContain('<form class="berichtrij-uitlichten" method="post" action="/made-cms/news/'.$this->open->id.'/featured">')
            ->toContain('<input type="hidden" name="featured" value="1">')
            ->toContain('<input type="hidden" name="screen[status][]" value="live">')
            ->toContain('<input type="hidden" name="screen[shown]" value="100">')
            ->toContain('aria-pressed="false" aria-label="Open dag op 2 november uitlichten" title="Uitlichten: zet dit bericht bovenaan op /nieuws"')
            ->not->toContain('berichtrij-uit"')
            ->and($club)->toContain('<input type="hidden" name="featured" value="0">')
            ->toContain('<button type="submit" class="berichtrij-ster aan" aria-pressed="true" aria-label="Clubkampioen 2026 uitlichten" title="Niet meer uitlichten">')
            ->toContain('<span class="berichtrij-uit">Uitgelicht</span>');
    });

    it('shows an article with its photo, its short address, its pill, the way to its screen and the way to edit it', function (): void {
        $row = articleRow(newsScreen(), $this->open);
        $photo = Media::query()->findOrFail($this->open->photo_id);

        expect($row)
            ->toContain('<img src="'.Storage::disk('public')->url($photo->thumb_path).'" alt="" loading="lazy" decoding="async">')
            ->toContain('<a class="boomrij-naam" id="made-cms-bericht-'.$this->open->id.'-titel" href="/made-cms/news/'.$this->open->id.'">Open dag op 2 november</a>')
            ->toContain('href="/made-cms/pages/'.$this->open->id.'/edit"')
            ->toContain('<span class="boomrij-pad" title="/nieuws/open-dag">…/open-dag</span>')
            ->toContain('15 okt · Marieke de Vries')
            ->toContain('<span class="status live">Live</span>')
            ->toContain('aria-label="Open dag op 2 november bewerken op de site"');
    });

    it('says what an article asks, and when it appears or changed', function (): void {
        $html = newsScreen();

        expect(articleRow($html, $this->clubkampioen))->toContain('<span class="boomrij-stip" aria-hidden="true"></span>')
            ->toContain('samenvatting en tekst leeg, concept sinds vandaag')
            ->toContain('2 okt')
            ->and(articleRow($html, $this->planned))->toContain('verschijnt op 1 november om 09:00')
            ->toContain('vandaag · Joost Bakker')
            ->toContain('<span class="status gepland">Ingepland</span>')
            ->not->toContain('boomrij-stip')
            ->and(articleRow($html, $this->draft))->toContain('nog leeg, nooit gepubliceerd')
            ->toContain('gisteren')
            ->toContain('<span class="status">Concept</span>')
            ->toContain('berichtrij-beeld leeg');
    });

    it('says when the planned changes of a live article appear', function (): void {
        $this->open->forceFill(['publish_at' => CarbonImmutable::parse('2026-10-22 07:30'), 'draft_strips' => [storedStrip('hero')], 'draft_started_at' => now()])->save();

        expect(articleRow(newsScreen(), $this->open))->toContain('concept sinds vandaag, wijzigingen verschijnen op 22 oktober om 07:30');
    });

    it('says of an article taken off the site that it is off the site, and counts its changes apart', function (): void {
        $offline = Page::factory()->article($this->overview)->at('/nieuws/toernooi')->datedAt(CarbonImmutable::parse('2026-09-20 12:00'))
            ->withStrips([storedStrip('hero')])->withDraft([storedStrip('cards')])
            ->create(['title' => 'Toernooi', 'slug' => 'toernooi', 'draft_started_at' => now()]);
        $back = Page::factory()->article($this->overview)->at('/nieuws/zomer')->datedAt(CarbonImmutable::parse('2026-09-01 12:00'))
            ->withStrips([storedStrip('hero')])->scheduledAt(CarbonImmutable::parse('2026-11-03 09:00'))
            ->create(['title' => 'Zomerkamp', 'slug' => 'zomer']);

        $html = newsScreen();
        $cards = str($html)->after('<section class="stand" aria-label="Stand van zaken" data-swap="cards">')->before('</section>')->value();

        expect(articleRow($html, $offline))->toContain('concept sinds vandaag, van de site gehaald')
            ->toContain('<span class="status">Concept</span>')
            ->not->toContain('nooit gepubliceerd')
            ->and(articleRow($html, $back))->toContain('komt terug op 3 november om 09:00')
            ->toContain('<span class="status gepland">Ingepland</span>')
            ->not->toContain('verschijnt')
            ->and($cards)->toContain('1 nog nooit gepubliceerd, 1 live met wijzigingen, 1 van de site gehaald')
            ->and($html)->toContain('Concept: niet op de site.');
    });

    it('offers the statuses and the switches with their articles over the whole collection', function (): void {
        $filters = str(newsScreen())->after('data-swap="filters">')->before('</form>')->value();

        expect($filters)
            ->toContain('id="made-cms-filter-status-live"')
            ->toContain('id="made-cms-filter-status-planned"')
            ->toContain('id="made-cms-filter-status-draft"')
            ->toContain('Concept: niet op de site.')
            ->toContain('<input type="checkbox" name="attention" value="1"><span class="filter-bol" aria-hidden="true"></span>Vraagt aandacht <span class="filter-aantal">1</span>')
            ->toContain('<input type="checkbox" name="changes" value="1">Wijzigingen in concept <span class="filter-aantal">2</span>')
            ->toContain('<input type="checkbox" name="featured" value="1">Uitgelicht <span class="filter-aantal">0</span>')
            ->and(strpos($filters, 'name="featured"'))->toBeLessThan((int) strpos($filters, 'name="attention"'));
    });

    it('finds every featured article with the switch Uitgelicht, also one not on the site yet', function (): void {
        $this->clubkampioen->forceFill(['featured' => true])->save();
        $this->draft->forceFill(['featured' => true])->save();
        $list = str(newsScreen('?featured=1'))->after('data-swap="list"')->value();

        expect(articleTitlesIn($list))->toBe(['Jeugdtraining', 'Clubkampioen 2026'])
            ->and($list)->toContain('2 van 4 berichten')
            ->toContain('<a class="filterchip" href="/made-cms/news" aria-label="Filter Uitgelicht weghalen" data-filter-link>Uitgelicht');
    });

    it('shows what a status finds in one list, with a chip, the count and the way back', function (): void {
        $html = newsScreen('?status[]=planned&status[]=live');
        $list = str($html)->after('data-swap="list"')->value();

        expect($list)->toContain('data-address="/made-cms/news?status%5B%5D=live&amp;status%5B%5D=planned"')
            ->toContain('3 van 4 berichten')
            ->toContain('<a class="filterchip" href="/made-cms/news?status%5B%5D=planned"')
            ->toContain('href="/made-cms/news" data-filter-link>Wis filters</a>')
            ->toContain('Gevonden')
            ->not->toContain('data-block="news_upcoming"')
            ->and(articleTitlesIn($list))->toBe(['Najaarscompetitie', 'Open dag op 2 november', 'Clubkampioen 2026']);
    });

    it('finds an article by its title or its address, and by what it asks', function (): void {
        expect(articleTitlesIn(str(newsScreen('?q=OPEN'))->after('data-swap="list"')->value()))->toBe(['Open dag op 2 november'])
            ->and(articleTitlesIn(str(newsScreen('?q=jeugd'))->after('data-swap="list"')->value()))->toBe(['Jeugdtraining'])
            ->and(articleTitlesIn(str(newsScreen('?attention=1'))->after('data-swap="list"')->value()))->toBe(['Clubkampioen 2026'])
            ->and(articleTitlesIn(str(newsScreen('?changes=1'))->after('data-swap="list"')->value()))->toBe(['Najaarscompetitie', 'Clubkampioen 2026']);
    });

    it('says when a search finds nothing', function (): void {
        expect(newsScreen('?q=bestaat-niet'))
            ->toContain('Geen berichten met deze filters.')
            ->toContain('0 van 4 berichten');
    });

    it('never refuses its address', function (string $query): void {
        expect(newsScreen($query))->toContain('Alle berichten</h2>');
    })->with([
        'an unknown status' => ['?status[]=hidden'],
        'a nested list' => ['?status[][]=live&q[]=x'],
        'a switch with a word' => ['?attention=nee&changes=misschien&featured=ja'],
        'a round that is none' => ['?shown=abc'],
        'too many rounds' => ['?shown=999999999'],
    ]);
});

describe('with categories', function (): void {
    beforeEach(function (): void {
        useCollections();
        $this->overview = newsOverview();
        $this->club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
        $this->youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
        $this->camp = liveArticle($this->overview, 'kamp', 'Zomerkamp', CarbonImmutable::parse('2026-10-15 12:00'));
        $this->camp->update(['category_id' => $this->youth->id]);
        $this->evening = liveArticle($this->overview, 'ledenavond', 'Ledenavond', CarbonImmutable::parse('2026-10-10 12:00'));
        $this->evening->update(['category_id' => $this->club->id]);
        $this->loose = liveArticle($this->overview, 'los', 'Los bericht', CarbonImmutable::parse('2026-10-05 12:00'));
    });

    it('offers the categories in their order with their articles, Zonder categorie last', function (): void {
        $window = str(newsScreen())->after('data-filter-popover="category"')->before('</details>')->value();
        preg_match_all('/name="category\[\]" value="([^"]+)"><span class="tagkeuze-naam">([^<]+)<\/span><span class="tagkeuze-aantal">(\d+)/', $window, $options);

        expect($window)->toContain('<summary class="filter"><span data-swap="filter-label-category">Categorie</span>')
            ->and($options[1])->toBe(['clubnieuws', 'jeugd', 'no_category'])
            ->and($options[2])->toBe(['Clubnieuws', 'Jeugd', 'Zonder categorie'])
            ->and($options[3])->toBe(['1', '1', '1']);
    });

    it('leaves Zonder categorie out while every article has a category', function (): void {
        $this->loose->update(['category_id' => $this->club->id]);

        expect(str(newsScreen())->after('data-filter-popover="category"')->before('</details>')->value())
            ->not->toContain('no_category');
    });

    it('finds the articles of a category, or without one, with a chip and the name in the window', function (): void {
        $html = newsScreen('?category[]=jeugd&category[]=no_category');
        $list = str($html)->after('data-swap="list"')->value();

        expect(articleTitlesIn($list))->toBe(['Zomerkamp', 'Los bericht'])
            ->and($html)->toContain('<span data-swap="filter-label-category">Categorie: 2 gekozen</span>')
            ->and($list)->toContain('<a class="filterchip" href="/made-cms/news?category%5B%5D=no_category" aria-label="Filter Jeugd weghalen" data-filter-link>Jeugd')
            ->toContain('<a class="filterchip" href="/made-cms/news?category%5B%5D=jeugd" aria-label="Filter Zonder categorie weghalen" data-filter-link>Zonder categorie')
            ->and(newsScreen('?category[]=jeugd'))->toContain('<span data-swap="filter-label-category">Categorie: Jeugd</span>');
    });

    it('finds an article by the name of its category, and says so in the search field', function (): void {
        $html = newsScreen('?q=clubnieuws');

        expect(articleTitlesIn(str($html)->after('data-swap="list"')->value()))->toBe(['Ledenavond'])
            ->and($html)->toContain('placeholder="Zoek op titel, adres of categorie"');
    });

    it('names the category in the row, a link that turns its filter on and off', function (): void {
        expect(articleRow(newsScreen(), $this->camp))
            ->toContain('<a class="boomrij-tag" id="made-cms-bericht-'.$this->camp->id.'-categorie" href="/made-cms/news?category%5B%5D=jeugd" title="Filter op Jeugd" data-filter-link>Jeugd</a>')
            ->and(articleRow(newsScreen('?category[]=jeugd'), $this->camp))
            ->toContain('<a class="boomrij-tag aan" id="made-cms-bericht-'.$this->camp->id.'-categorie" href="/made-cms/news" title="Filter op Jeugd weghalen" data-filter-link>Jeugd</a>')
            ->and(articleRow(newsScreen(), $this->loose))->not->toContain('boomrij-tag');
    });

    it('never refuses a category that is gone', function (): void {
        $html = newsScreen('?category[]=weg');

        expect($html)->toContain('<span data-swap="filter-label-category">Categorie</span>')
            ->and(articleTitlesIn(str($html)->after('data-swap="list"')->value()))->toBe(['Zomerkamp', 'Ledenavond', 'Los bericht']);
    });
});

it('has no window Categorie and searches no category without categories', function (): void {
    useCollections();
    liveArticle(newsOverview(), 'kamp', 'Zomerkamp', CarbonImmutable::parse('2026-10-15 12:00'));
    $html = newsScreen();

    expect($html)->not->toContain('data-filter-popover="category"')
        ->toContain('placeholder="Zoek op titel of adres"')
        ->not->toContain('boomrij-tag');
});

describe('in rounds', function (): void {
    beforeEach(function (): void {
        useCollections();
        $this->overview = newsOverview();
        Page::factory()->count(52)->article($this->overview)->published()->withMeta(null, 'Omschrijving.')
            ->sequence(fn ($sequence): array => [
                'title' => 'Bericht '.($sequence->index + 1),
                'slug' => 'bericht-'.($sequence->index + 1),
                'dated_at' => CarbonImmutable::parse('2026-10-01')->addHours($sequence->index),
            ])
            ->create()
            ->each(fn (Page $page) => $page->route()->create(['path' => '/nieuws/'.$page->slug]));
    });

    it('shows a round of the articles on the site, with the way to the next and where the focus goes', function (): void {
        $html = newsScreen();
        $next = Page::query()->where('title', 'Bericht 2')->firstOrFail();
        $live = str($html)->after('data-block="news_live"')->before('</section>')->value();

        expect(articleTitlesIn($live))->toHaveCount(50)
            ->and($live)->toContain('<a class="actie klein" href="/made-cms/news?shown=100" data-filter-link data-focus="made-cms-bericht-'.$next->id.'-titel">Meer tonen</a>')
            ->toContain('50 van 52 getoond');
    });

    it('shows every round the address asks for', function (): void {
        $live = str(newsScreen('?shown=100'))->after('data-block="news_live"')->before('</section>')->value();

        expect(articleTitlesIn($live))->toHaveCount(52)
            ->and($live)->not->toContain('Meer tonen');
    });

    it('shows what a search finds in rounds too', function (): void {
        $list = str(newsScreen('?status[]=live'))->after('data-swap="list"')->value();

        expect(articleTitlesIn($list))->toHaveCount(50)
            ->and($list)->toContain('href="/made-cms/news?status%5B%5D=live&amp;shown=100" data-filter-link data-focus=');
    });

    it('starts at the first round again when the search changes', function (): void {
        $html = newsScreen('?status[]=live&shown=100');

        expect($html)->toContain('href="/made-cms/news" data-filter-link>Wis filters</a>')
            ->toContain('<a class="filterchip" href="/made-cms/news"')
            ->and(articleTitlesIn(str($html)->after('data-swap="list"')->value()))->toHaveCount(52);
    });

    it('always shows every article that is not on the site yet', function (): void {
        Page::factory()->count(55)->article($this->overview)->create();

        $upcoming = str(newsScreen())->after('data-block="news_upcoming"')->before('</section>')->value();

        expect(articleTitlesIn($upcoming))->toHaveCount(55)
            ->and($upcoming)->not->toContain('Meer tonen');
    });
});

it('asks the database the same, however many articles the site has', function (): void {
    useCollections();
    noteRunningVersion();
    $overview = newsOverview();
    $article = fn () => Page::factory()->article($overview)->published()->datedAt(now()->subDay())
        ->state(fn (): array => [
            'author_id' => Editor::factory()->create()->id,
            'updated_by' => Editor::factory()->create()->id,
            'photo_id' => Media::factory()->create()->id,
        ]);
    $article()->at('/nieuws/eerste')->create();

    $queries = 0;
    DB::listen(function (QueryExecuted $query) use (&$queries): void {
        $queries++;
    });
    $count = function () use (&$queries): int {
        $queries = 0;
        newsScreen();

        return $queries;
    };

    $few = $count();
    $article()->count(59)->create()->each(fn (Page $page) => $page->route()->create(['path' => '/nieuws/bericht-'.$page->id]));

    expect($count())->toBe($few);
});

describe('the deleted articles', function (): void {
    beforeEach(function (): void {
        useCollections();
        $this->overview = newsOverview();
    });

    it('lists them below the list, without their asterisks, with the address they get back and the way to restore them', function (): void {
        $article = Page::factory()->article($this->overview)->at('/nieuws/open-dag')->create(['title' => 'Open *dag*', 'slug' => 'open-dag']);
        DeletePage::run($article);
        Page::factory()->article($this->overview)->at('/nieuws/blijft')->create(['title' => 'Blijft']);

        $html = newsScreen();
        $block = str($html)->after('id="made-cms-verwijderd"')->value();

        expect($html)->toContain('<h2 id="made-cms-verwijderd">Verwijderde berichten</h2>')
            ->and(strpos($html, 'id="made-cms-verwijderd"'))->toBeGreaterThan(strpos($html, 'data-swap="list"'))
            ->and($block)->toContain('Tot 30 dagen na het verwijderen zet je een bericht terug; daarna is het definitief weg.')
            ->toContain('<span class="punt-titel">Open dag</span>')
            ->toContain('<span class="boomrij-pad">/nieuws/open-dag</span> · verwijderd op 20 oktober')
            ->toContain('<form method="post" action="/made-cms/pages/'.$article->id.'/restore">')
            ->toContain('aria-label="Open dag terugzetten">Terugzetten</button>')
            ->not->toContain('Blijft');
    });

    it('leaves the block out while nothing is deleted', function (): void {
        Page::factory()->article($this->overview)->at('/nieuws/blijft')->create(['title' => 'Blijft']);

        expect(newsScreen())->not->toContain('Verwijderde berichten');
    });

    it('lists them whatever the search, and once every article is deleted', function (): void {
        DeletePage::run(Page::factory()->article($this->overview)->at('/nieuws/weg')->create(['title' => 'Weg']));

        expect(newsScreen())->toContain('Er zijn nog geen berichten.')
            ->toContain('<span class="punt-titel">Weg</span>')
            ->and(newsScreen('?q=kamp&status[]=live'))->toContain('<span class="punt-titel">Weg</span>');
    });

    it('says a page for the news comes first while there is none', function (): void {
        $article = Page::factory()->article($this->overview)->at('/nieuws/weg')->create(['title' => 'Weg']);
        DeletePage::run($article);
        Page::query()->whereKey($this->overview->id)->toBase()->update(['type' => null]);

        expect(newsScreen())->toContain('<span class="punt-titel">Weg</span>')
            ->toContain('Maak eerst een pagina voor je nieuws, of zet die terug.')
            ->not->toContain('/made-cms/pages/'.$article->id.'/restore');
    });

    it('says in the block why an article was not restored, also once nothing is left to restore', function (): void {
        $this->withSession(['errors' => (new ViewErrorBag)->put('default', new MessageBag(['restore' => 'Open dag is al teruggezet.']))]);

        $html = newsScreen();

        expect($html)->toContain('<h2 id="made-cms-verwijderd">Verwijderde berichten</h2>')
            ->toContain('<p class="bericht fout" role="alert">Open dag is al teruggezet.</p>')
            ->and(strpos($html, 'Open dag is al teruggezet.'))->toBeGreaterThan(strpos($html, 'id="made-cms-verwijderd"'));
    });

    it('asks the database the same, however many articles are deleted', function (): void {
        noteRunningVersion();
        DeletePage::run(Page::factory()->article($this->overview)->at('/nieuws/eerste')->create());
        $queries = 0;
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries++;
        });
        $count = function () use (&$queries): int {
            $queries = 0;
            newsScreen();

            return $queries;
        };

        $few = $count();
        foreach (range(1, 20) as $number) {
            DeletePage::run(Page::factory()->article($this->overview)->at('/nieuws/bericht-'.$number)->create());
        }

        expect($count())->toBe($few);
    });
});

it('speaks English when the launcher does', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);
    useCollections();
    $overview = newsOverview();
    Page::factory()->article($overview)->at('/nieuws/concept')->create(['title' => 'Concept']);

    expect(newsScreen())
        ->toContain('All articles')
        ->toContain('Not on the site yet')
        ->toContain('On the site')
        ->toContain('Draft')
        ->not->toContain('Nog niet op de site');
});

it('names the screen after the label the site gives its collection, in its title, the menu and the link to the site', function (): void {
    useCollectionsWith(new InlineCollection('nieuws', name: 'Blog'));
    newsOverview();

    expect(newsScreen())
        ->toContain('<h1 id="made-cms-titel">Blog</h1>')
        ->toContain('<title>Blog · ')
        ->toContain('aria-label="Blog op de site, /nieuws, opent in een nieuw tabblad">Blog op de site')
        ->toContain('<a class="navitem actief" href="/made-cms/news" aria-current="page"><span class="merk" aria-hidden="true"></span>Blog</a>')
        ->not->toContain('Nieuws op de site');
});
