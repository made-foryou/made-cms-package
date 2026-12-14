<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\FindMedia;
use Made\CmsPackage\Content\Actions\SyncLinkUsage;
use Made\CmsPackage\Content\Actions\SyncMediaUsage;
use Made\CmsPackage\Content\Actions\TakeArticleOffline;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageVersion;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Tests\Fixtures\Collections\InlineCollection;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    $this->travelTo(CarbonImmutable::parse('2026-10-22 12:00:00'));
    useCollections();
    $this->overview = newsOverview();
    $this->writer = Editor::factory()->withRoles(Role::ContentManager)->create(['name' => 'Muriël de Graaf']);
    $this->actingAs($this->writer, 'made-cms');
});

function articleScreen(Page $article): string
{
    return (string) test()->get('made-cms/news/'.$article->id)->assertOk()->getContent();
}

/**
 * A published article with a photo with an alt text and a summary, so it asks for nothing of its own.
 */
/**
 * The card "In de lijst" of the screen of an article.
 */
function listingCard(string $html): string
{
    return str($html)->after('<section class="kaart" aria-labelledby="made-cms-lijst">')->before('<section class="kaart"')->value();
}

/**
 * The card "Hoe je link gedeeld wordt" of the screen of an article.
 */
function shareCard(string $html): string
{
    return str($html)->after('id="made-cms-share"')->before('<section class="kaart"')->value();
}

function settledArticle(Page $overview, array $attributes = []): Page
{
    $article = Page::factory()->article($overview)->published()->datedAt(CarbonImmutable::parse('2026-10-15 10:12'))
        ->withMeta(null, 'Schrijf je in voor de clubkampioenschappen.')
        ->withPhoto(Media::factory()->create(['alt' => 'Spelers aan de tafels']))
        ->withStrips([storedStrip()])
        ->at('/nieuws/clubkampioenschappen')
        ->create(['title' => 'De *clubkampioenschappen* 2026', 'slug' => 'clubkampioenschappen', 'summary' => 'Schrijf je in.', ...$attributes]);
    SyncMediaUsage::run($article);

    return $article;
}

it('opens an article at its own address', function (): void {
    $article = settledArticle($this->overview);

    expect(route('made-cms-package.news.show', ['page' => $article], false))->toBe('/made-cms/news/'.$article->id);
});

it('sends a guest to the login, and refuses an editor who does not open the news', function (): void {
    $article = settledArticle($this->overview);

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->get('made-cms/news/'.$article->id)
        ->assertForbidden();

    auth('made-cms')->logout();

    $this->get('made-cms/news/'.$article->id)->assertRedirect(route('made-cms-package.login'));
});

it('answers 404 for a page of the tree, a deleted article and one that is not there', function (): void {
    $deleted = Page::factory()->article($this->overview)->trashed()->at('/nieuws/weg')->create();

    $this->get('made-cms/news/'.$this->overview->id)->assertNotFound();
    $this->get('made-cms/news/'.$deleted->id)->assertNotFound();
    $this->get('made-cms/news/'.missingId())->assertNotFound();
});

it('answers 404 for an article while the site has no collection', function (): void {
    $article = settledArticle($this->overview);
    useCollectionsWith();

    $this->get('made-cms/news/'.$article->id)->assertNotFound();
});

it('names a live article without its asterisks, with its pill, its address and the way to the site', function (): void {
    $article = settledArticle($this->overview);

    expect(articleScreen($article))
        ->toContain('<title>De clubkampioenschappen 2026 · TTV Merwestad</title>')
        ->toContain('<h1 id="made-cms-titel">De clubkampioenschappen 2026</h1>')
        ->toContain('<a href="/made-cms/news">Nieuws</a>')
        ->toContain('<span class="status live">Live</span>')
        ->toContain('<a class="adres" href="/nieuws/clubkampioenschappen" target="_blank" rel="noopener">localhost/nieuws/clubkampioenschappen</a>')
        ->toContain('Bekijk op de site')
        ->toContain('<a class="knop" href="/made-cms/pages/'.$article->id.'/edit">Bewerken op de site</a>');
});

it('names a draft and a planned article without a way to the site', function (): void {
    $draft = Page::factory()->article($this->overview)->at('/nieuws/concept')->create(['title' => 'Concept']);
    $planned = Page::factory()->article($this->overview)->scheduledAt(CarbonImmutable::parse('2026-11-01 09:00'))
        ->withDraft([storedStrip()])->at('/nieuws/gepland')->create(['title' => 'Gepland']);

    expect(articleScreen($draft))
        ->toContain('<span class="status">Concept</span>')
        ->toContain('<span class="adres">localhost/nieuws/concept</span>')
        ->not->toContain('Bekijk op de site')
        ->and(articleScreen($planned))
        ->toContain('<span class="status gepland">Ingepland</span>')
        ->not->toContain('Bekijk op de site');
});

it('marks the news as current in the menu', function (): void {
    expect(articleScreen(settledArticle($this->overview)))->toContain('aria-current="page"');
});

describe('the card "Hoe het ervoor staat"', function (): void {
    it('says a live article that asks for nothing stands well', function (): void {
        expect(articleScreen(settledArticle($this->overview)))
            ->toContain('<h2 id="made-cms-stand">Hoe het ervoor staat</h2>')
            ->toContain('Niets vraagt aandacht. Het staat er goed voor.');
    });

    it('asks a draft for a photo and a summary, with the way to In de lijst', function (): void {
        $draft = Page::factory()->article($this->overview)->withMeta(null, 'Kom kijken.')->at('/nieuws/concept')
            ->create(['title' => 'Concept', 'summary' => null]);

        expect(articleScreen($draft))
            ->toContain('Nog geen foto')
            ->toContain('Nog geen samenvatting')
            ->toContain('<a class="tekstlink klein" href="#made-cms-lijst">Kies er een hieronder</a>')
            ->toContain('<a class="tekstlink klein" href="#made-cms-lijst">Schrijf er een hieronder</a>');
    });

    it('says at once that the changes of a live article wait in its draft, with the way into the edit shell', function (): void {
        $article = settledArticle($this->overview);
        $article->forceFill(['draft_strips' => [storedStrip(id: 'b')], 'draft_started_at' => now()])->save();

        expect(articleScreen($article))
            ->toContain('Wijzigingen in concept')
            ->toContain('Bezoekers zien nog de vorige versie, tot je publiceert.')
            ->toContain('<a class="tekstlink klein" href="/made-cms/pages/'.$article->id.'/edit">Bekijk en publiceer op de site</a>');
    });

    it('asks for the alt text of the photo, leading to Media for an editor who opens it', function (): void {
        $photo = Media::factory()->create(['alt' => null]);
        $article = settledArticle($this->overview, ['photo_id' => $photo->id]);
        SyncMediaUsage::run($article);

        expect(articleScreen($article))
            ->toContain('Foto zonder alt-tekst')
            ->toContain('<a class="tekstlink klein" href="/made-cms/media?file='.$photo->id.'">Vul in bij Media</a>');
    });
});

describe('the card "De basis"', function (): void {
    it('holds the title with its asterisks, the address and the writers who open the news, the writer chosen', function (): void {
        Editor::factory()->withRoles(Role::Owner)->create(['name' => 'Ayla Bakker']);
        Editor::factory()->withRoles(Role::SeoSpecialist)->create(['name' => 'Sem de Vries']);
        $article = settledArticle($this->overview, ['author_id' => $this->writer->id, 'author_shown' => true]);
        $html = articleScreen($article);

        expect($html)
            ->toContain('<h2 id="made-cms-basis">De basis</h2>')
            ->toContain('wat het bericht is en waar het staat')
            ->toContain('<form class="formulier" method="post" action="/made-cms/news/'.$article->id.'" data-unsaved>')
            ->toContain('value="De *clubkampioenschappen* 2026"')
            ->toContain('value="clubkampioenschappen"')
            ->toContain('Het laatste stuk van het adres. Verander je dit, dan stuurt het oude adres vanzelf door.')
            ->toContain('<option value="'.$this->writer->id.'" selected>Muriël de Graaf</option>')
            ->toContain('>Ayla Bakker</option>')
            ->not->toContain('Sem de Vries')
            ->not->toContain('Kies een schrijver')
            ->toContain('id="made-cms-author_shown" name="author_shown" value="1" checked');
    });

    it('asks the category between the address and the writer, the one of the article chosen and none last', function (): void {
        $club = Category::factory()->named('Clubnieuws')->atPosition(1)->create();
        $youth = Category::factory()->named('Jeugd')->atPosition(2)->create();
        $card = str(articleScreen(settledArticle($this->overview, ['category_id' => $youth->id])))
            ->after('<section class="kaart" aria-labelledby="made-cms-basis">')->before('</section>')->value();

        expect($card)
            ->toContain('<label for="made-cms-category">Categorie</label>')
            ->toContain('Bezoekers zien de categorie bij het bericht en kunnen erop filteren.')
            ->toContain('<option value="'.$club->id.'">Clubnieuws</option><option value="'.$youth->id.'" selected>Jeugd</option><option value="none">Geen categorie</option>')
            ->and(strpos($card, 'name="slug"'))->toBeLessThan(strpos($card, 'name="category"'))
            ->and(strpos($card, 'name="category"'))->toBeLessThan(strpos($card, 'name="author_id"'));
    });

    it('chooses Geen categorie for an article without one, and asks nothing without categories', function (): void {
        $article = settledArticle($this->overview);

        expect(articleScreen($article))->not->toContain('name="category"');

        Category::factory()->named('Jeugd')->create();

        expect(articleScreen($article))->toContain('<option value="none" selected>Geen categorie</option>');
    });

    it('asks to choose a writer while the article has none', function (): void {
        $draft = Page::factory()->article($this->overview)->at('/nieuws/concept')->create(['title' => 'Concept', 'author_id' => null]);

        expect(articleScreen($draft))
            ->toContain('<option value="" selected>Kies een schrijver</option>')
            ->toContain('Het laatste stuk van het adres. Leeg laten maakt het van de titel.');
    });

    it('keeps a writer who no longer opens the news, and says so', function (): void {
        $former = Editor::factory()->withRoles(Role::SeoSpecialist)->create(['name' => 'Sem de Vries']);
        $article = settledArticle($this->overview, ['author_id' => $former->id]);

        expect(articleScreen($article))
            ->toContain('<option value="'.$former->id.'" selected>Sem de Vries (opent Nieuws niet meer)</option>');
    });
});

describe('the card "In de lijst"', function (): void {
    it('sketches the article in the list with its photo and its summary, saving on its own', function (): void {
        $article = settledArticle($this->overview);
        $html = articleScreen($article);
        $card = str($html)->after('<section class="kaart" aria-labelledby="made-cms-lijst">')->before('<section class="kaart"')->value();

        expect($card)
            ->toContain('<h2 id="made-cms-lijst">In de lijst</h2>')
            ->toContain('zo staat het op /nieuws')
            ->toContain('action="/made-cms/news/'.$article->id.'/listing" data-share data-unsaved')
            ->toContain('<span class="deellink-domein">15 oktober</span>')
            ->toContain('<span class="deellink-titel" data-slot="share-title">De <em>clubkampioenschappen</em> 2026</span>')
            ->toContain('<input type="hidden" name="photo" value="'.$article->photo_id.'" data-slot="share-value">')
            ->toContain('>Schrijf je in.</textarea>')
            ->toContain('&quot;title&quot;:null')
            ->and(strpos($html, 'aria-labelledby="made-cms-basis"'))->toBeLessThan(strpos($html, 'aria-labelledby="made-cms-lijst"'))
            ->and(strpos($html, 'aria-labelledby="made-cms-lijst"'))->toBeLessThan(strpos($html, '<h2 id="made-cms-inhoud">'));
    });

    it('measures the photo as a shared link shows it while the article has no share image of its own', function (): void {
        config(['made-cms-package.meta.share_image' => 'http://localhost/standaard.jpg']);
        $small = Page::factory()->article($this->overview)->withPhoto(Media::factory()->create(['width' => 400, 'height' => 300]))
            ->at('/nieuws/klein')->create(['title' => 'Klein']);
        $none = Page::factory()->article($this->overview)->at('/nieuws/leeg')->create(['title' => 'Leeg']);
        $shared = Page::factory()->article($this->overview)->withPhoto(Media::factory()->create(['width' => 400, 'height' => 300]))
            ->withShareImage(Media::factory()->create())->at('/nieuws/eigen')->create(['title' => 'Eigen']);

        expect(listingCard(articleScreen($small)))->toContain('<strong>Deze foto is klein.</strong>')
            ->and(listingCard(articleScreen($none)))->toContain('<span class="melding-tekst">Zonder foto toont een gedeelde link de standaardafbeelding van de site.</span>')
            ->not->toContain('src="http://localhost/standaard.jpg"')
            ->and(listingCard(articleScreen($shared)))->not->toContain('<strong>Deze foto is klein.</strong>')
            ->toContain('&quot;fit&quot;:null');
    });

    it('says a shared link shows no image without a photo when the site has no default', function (): void {
        config(['made-cms-package.meta.share_image' => null]);
        $none = Page::factory()->article($this->overview)->at('/nieuws/leeg')->create(['title' => 'Leeg']);

        expect(listingCard(articleScreen($none)))
            ->toContain('<span class="melding-tekst">Zonder foto staat er in een gedeelde link geen plaatje: de site heeft geen standaardafbeelding.</span>');
    });

    it('says when a draft and a planned article appear', function (): void {
        $draft = Page::factory()->article($this->overview)->at('/nieuws/concept')->create(['title' => 'Concept']);
        $planned = Page::factory()->article($this->overview)->scheduledAt(CarbonImmutable::parse('2026-11-01 09:00'))
            ->withDraft([storedStrip()])->at('/nieuws/gepland')->create(['title' => 'Gepland']);

        expect(articleScreen($draft))->toContain('<span class="deellink-domein">Verschijnt bij publicatie</span>')
            ->and(articleScreen($planned))->toContain('<span class="deellink-domein">Verschijnt op 1 november</span>');
    });

    it('has the picker and the crop step once for both photo fields', function (): void {
        $html = articleScreen(settledArticle($this->overview));

        expect(substr_count($html, '<dialog class="kiezer"'))->toBe(1)
            ->and(substr_count($html, '<dialog class="bijsnijden"'))->toBe(1)
            ->and(substr_count($html, ' data-share '))->toBe(2);
    });
});

describe('the card "Wat erin staat"', function (): void {
    it('says first what is changed here and not on the site, then lists the strips with the way into the edit shell', function (): void {
        $html = articleScreen(settledArticle($this->overview));

        expect($html)
            ->toContain('<h2 id="made-cms-inhoud">Wat erin staat</h2>')
            ->toContain('De titel, de schrijver en de foto pas je hier aan, niet op de site.')
            ->toContain('href="/made-cms/pages/')
            ->and(strpos($html, 'pas je hier aan, niet op de site.'))->toBeLessThan(strpos($html, '<ul class="stroken">'));
    });
});

describe('the cards of Google and of a shared link', function (): void {
    it('shows how google sees the article, saving it as the card of a page does', function (): void {
        $article = settledArticle($this->overview);

        expect(articleScreen($article))
            ->toContain('<h2 id="made-cms-google-kop">Hoe Google het ziet</h2>')
            ->toContain('action="/made-cms/pages/'.$article->id.'/meta"')
            ->toContain('Mag Google het tonen');
    });

    it('follows the summary in google while the article has no description of its own', function (): void {
        $article = settledArticle($this->overview, ['meta_description' => null, 'summary' => 'Honderd bezoekers speelden mee.']);
        $html = articleScreen($article);

        expect($html)
            ->toContain('placeholder="Honderd bezoekers speelden mee."')
            ->toContain('data-meta-count="description">31 van 155 tekens · uit het bericht</p>')
            ->toContain('<span class="google-tekst" data-meta-preview="description">Honderd bezoekers speelden mee.</span>')
            ->and(json_decode(html_entity_decode((string) preg_replace('/.*<form class="formulier" method="post" action="[^"]*\\/meta" data-meta data-config="([^"]*)".*/s', '$1', $html)), true))
            ->toMatchArray(['descriptionFallback' => 'Honderd bezoekers speelden mee.']);
    });

    it('counts the description of its own when the article has one', function (): void {
        $html = articleScreen(settledArticle($this->overview));

        expect($html)
            ->toContain('data-meta-count="description">43 van 155 tekens</p>')
            ->toContain('placeholder="Schrijf je in."');
    });

    it('shows the switch of the sitemap in the words of an article', function (bool $inSitemap): void {
        $article = settledArticle($this->overview, ['in_sitemap' => $inSitemap]);

        expect(articleScreen($article))
            ->toContain('id="made-cms-in_sitemap" name="in_sitemap" value="1"'.($inSitemap ? ' checked' : ''))
            ->toContain('<span class="veld-hint" id="made-cms-in_sitemap-hint">Uit betekent: niet in de sitemap. Het bericht blijft bereikbaar en Google vindt het nog via links.</span>');
    })->with([true, false]);

    it('links an editor who opens the Meta-overzicht to its articles there', function (): void {
        $article = settledArticle($this->overview);
        $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist, Role::ContentManager)->create(), 'made-cms');

        expect(articleScreen($article))->toContain('<a class="tekstlink klein" href="/made-cms/meta-tags?soort=berichten">Alle berichten in Meta-overzicht</a>');
    });

    it('says an article Google may not show never goes into the sitemap', function (): void {
        $article = settledArticle($this->overview, ['indexable' => false]);

        expect(articleScreen($article))->toContain('Een bericht dat Google niet mag tonen, komt nooit in de sitemap.');
    });

    it('shows how a shared link shows the article, with its share image in the photo field', function (): void {
        $article = settledArticle($this->overview);

        expect(articleScreen($article))
            ->toContain('id="made-cms-share"')
            ->toContain('action="/made-cms/pages/'.$article->id.'/share-image"');
    });

    it('shares the photo of the article while it has no share image of its own, and says so', function (): void {
        config(['made-cms-package.meta.share_image' => 'http://localhost/standaard.jpg']);
        $article = settledArticle($this->overview);
        $plain = Page::factory()->article($this->overview)->at('/nieuws/zonder-foto')->create(['title' => 'Zonder foto']);
        $photo = FindMedia::run([(int) $article->photo_id])->find((int) $article->photo_id);

        expect(shareCard(articleScreen($article)))
            ->toContain('<span class="melding-tekst">Dit bericht deelt de foto uit In de lijst. Kies een eigen afbeelding om dat te veranderen.</span>')
            ->toContain('src="'.$photo?->thumb.'"')
            ->and(shareCard(articleScreen($plain)))
            ->toContain('<span class="melding-tekst">Dit bericht gebruikt de standaardafbeelding van de site. Kies een eigen afbeelding om dat te veranderen.</span>')
            ->toContain('src="http://localhost/standaard.jpg"');
    });
});

describe('the column "In het kort"', function (): void {
    it('says when a live article appeared, who wrote it, its photo and its strips', function (): void {
        $html = articleScreen(settledArticle($this->overview, ['author_id' => $this->writer->id, 'author_shown' => false]));

        expect($html)
            ->toContain('<p class="paginakort-regel">Live sinds 15 oktober.</p>')
            ->toContain('<dt>Status</dt><dd>Live</dd>')
            ->toContain('<dt>Verschenen</dt><dd>15 oktober</dd>')
            ->toContain('<dt>Schrijver</dt><dd>Muriël de Graaf (niet getoond)</dd>')
            ->toContain('<dt>Foto</dt><dd>ja, met alt-tekst</dd>')
            ->toContain('<dt>Stroken</dt><dd>1, met 1 veld</dd>');
    });

    it('names the category of an article after when it appeared, and leaves it out without one', function (): void {
        $youth = Category::factory()->named('Jeugd')->create();
        $article = settledArticle($this->overview, ['category_id' => $youth->id]);

        expect(articleScreen($article))
            ->toMatch('#<dt>Verschenen</dt><dd>15 oktober</dd>\s*<dt>Categorie</dt><dd>Jeugd</dd>\s*<dt>Schrijver</dt>#');

        $article->forceFill(['category_id' => null])->save();

        expect(articleScreen($article))->not->toContain('<dt>Categorie</dt>');
    });

    it('says when a planned article appears', function (): void {
        $planned = Page::factory()->article($this->overview)->scheduledAt(CarbonImmutable::parse('2026-11-01 09:00'))
            ->withDraft([storedStrip()])->at('/nieuws/gepland')->create(['title' => 'Gepland']);

        expect(articleScreen($planned))
            ->toContain('<p class="paginakort-regel">Verschijnt op 1 november om 09:00.</p>')
            ->toContain('<dt>Verschijnt</dt><dd>1 november, 09:00</dd>');
    });

    it('says whether the article is featured', function (): void {
        $article = settledArticle($this->overview);

        expect(articleScreen($article))
            ->toContain('<p class="paginakort-regel">Live sinds 15 oktober.</p>')
            ->toContain('<dt>Uitgelicht</dt><dd>nee</dd>');

        $article->forceFill(['featured' => true])->save();

        expect(articleScreen($article))
            ->toContain('<p class="paginakort-regel">Live en uitgelicht sinds 15 oktober.</p>')
            ->toContain('<dt>Uitgelicht</dt><dd>ja</dd>');
    });

    it('says a draft is not on the site yet, without a writer or a photo', function (): void {
        $draft = Page::factory()->article($this->overview)->at('/nieuws/concept')->create(['title' => 'Concept', 'author_id' => null]);

        expect(articleScreen($draft))
            ->toContain('<p class="paginakort-regel">Concept: nog niet op de site.</p>')
            ->toContain('<dt>Verschijnt</dt><dd>nog niet gekozen</dd>')
            ->toContain('<dt>Schrijver</dt><dd>niemand</dd>')
            ->toContain('<dt>Foto</dt><dd>nog geen</dd>');
    });

    it('says an article taken off the site is off it, and keeps the day it appeared', function (): void {
        $article = settledArticle($this->overview);
        TakeArticleOffline::run($article);

        expect(articleScreen($article))
            ->toContain('<p class="paginakort-regel">Van de site gehaald: bezoekers zien het niet. Publiceer het weer als je wilt.</p>')
            ->toContain('<dt>Status</dt><dd>Concept</dd>')
            ->toContain('<dt>Verschenen</dt><dd>15 oktober</dd>')
            ->toContain('<span class="deellink-domein">15 oktober</span>')
            ->toContain('<label for="made-cms-publish_at">Komt terug op</label>')
            ->not->toContain('nog niet op de site')
            ->not->toContain('Verschijnt');
    });

    it('says an article taken off the site and planned again comes back, under the day it appeared', function (): void {
        $article = settledArticle($this->overview);
        TakeArticleOffline::run($article);
        $article->refresh()->forceFill(['publish_at' => CarbonImmutable::parse('2026-11-01 09:00')])->save();

        expect(articleScreen($article))
            ->toContain('<p class="paginakort-regel">Komt terug op 1 november om 09:00.</p>')
            ->toContain('<dt>Status</dt><dd>Ingepland</dd>')
            ->toContain('<dt>Verschenen</dt><dd>15 oktober</dd>')
            ->toContain('<span class="deellink-domein">15 oktober</span>')
            ->not->toContain('Verschijnt');
    });
});

it('lists the versions with the way back, as the screen of a page does', function (): void {
    $article = settledArticle($this->overview);

    expect(articleScreen($article))->toContain('id="made-cms-versies"');
});

it('speaks english to an editor who reads english', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);

    expect(articleScreen(settledArticle($this->overview)))
        ->toContain('<h2 id="made-cms-inhoud">What is in it</h2>')
        ->toContain('<h2 id="made-cms-kort" class="paginakort-label">In short</h2>');
});

/**
 * The card Publiceren of the screen of an article, from its heading to its end.
 */
function publishCard(Page $article): string
{
    $screen = articleScreen($article);
    $start = (int) strpos($screen, '<section class="kaart publiceren"');

    return substr($screen, $start, (int) strpos($screen, '</section>', $start) - $start);
}

it('places the card Publiceren between how the article stands and its basics', function (): void {
    $screen = articleScreen(settledArticle($this->overview));

    expect(strpos($screen, 'id="made-cms-publiceren"'))->toBeGreaterThan((int) strpos($screen, 'Hoe het ervoor staat'))
        ->and(strpos($screen, 'id="made-cms-publiceren"'))->toBeLessThan((int) strpos($screen, 'id="made-cms-basis"'));
});

it('offers to publish or plan an article that was never published, which has no date yet', function (): void {
    $article = Page::factory()->article($this->overview)->withDraft([storedStrip()])->at('/nieuws/open-dag')->create(['title' => 'Open dag']);

    expect(publishCard($article))
        ->toContain('Nog niet gepubliceerd')
        ->toContain('Bezoekers zien dit bericht niet. Publiceer het nu, of kies een moment.')
        ->toContain('action="'.route('made-cms-package.news.publish', ['page' => $article], false).'"')
        ->toContain('>Publiceren</button>')
        ->toContain('>Inplannen</summary>')
        ->toContain('action="'.route('made-cms-package.news.schedule', ['page' => $article], false).'"')
        ->toContain('Datum bij het bericht: de dag dat het verschijnt')
        ->toContain('Staat bij het bericht en bepaalt de volgorde op /nieuws.')
        ->not->toContain('Planning weghalen')
        ->not->toContain('Van de site halen')
        ->not->toContain('name="dated_on"');
});

it('says when a planned article appears and who planned it, with the way to change the moment or publish it now', function (): void {
    $planner = Editor::factory()->create(['name' => 'Menno']);
    $article = Page::factory()->article($this->overview)->withDraft([storedStrip()])->at('/nieuws/open-dag')
        ->scheduledAt(CarbonImmutable::parse('2026-11-01 09:00'), $planner)->create(['title' => 'Open dag']);

    expect(publishCard($article))
        ->toContain('Verschijnt op 1 november om 09:00')
        ->toContain('Klaargezet door Menno. Tot dan zien bezoekers het niet.')
        ->toContain('>Moment wijzigen</summary>')
        ->toContain('value="2026-11-01T09:00"')
        ->toContain('>Planning weghalen</button>')
        ->toContain('action="'.route('made-cms-package.news.unschedule', ['page' => $article], false).'"')
        ->toContain('>Nu publiceren</button>')
        ->toContain('Datum bij het bericht: de dag dat het verschijnt');
});

it('says a plan is late while it is not published yet', function (): void {
    $article = Page::factory()->article($this->overview)->withDraft([storedStrip()])->at('/nieuws/open-dag')
        ->scheduledAt(CarbonImmutable::parse('2026-10-22 11:00'))->create(['title' => 'Open dag']);

    expect(publishCard($article))
        ->toContain('Stond gepland vandaag om 11:00')
        ->toContain('Het is nog niet gepubliceerd. Publiceer het nu, of kies een nieuw moment.');
});

it('says since when a live article is on the site and who published it last, with the way to take it off', function (): void {
    $publisher = Editor::factory()->create(['name' => 'Menno']);
    $article = settledArticle($this->overview);
    PageVersion::factory()->create(['page_id' => $article->id, 'published_by' => $publisher->id, 'published_at' => CarbonImmutable::parse('2026-10-20 14:12')]);
    useStripTypes();
    $link = Link::factory()->toPage($article)->create();
    $teams = Page::factory()->published()->at('/teams')
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Lees meer', 'link' => ['link' => $link->id]]], id: 'a')])->create();
    SyncLinkUsage::run($teams);
    Redirect::factory()->at('/kampioenschappen')->create(['link_id' => $link->id]);

    expect(publishCard($article))
        ->toContain('Live sinds 15 oktober')
        ->toContain('Laatst gepubliceerd 20 oktober, 14:12 door Menno. Van de site halen bewaart het bericht als concept.')
        ->toContain('>Van de site halen</summary>')
        ->toContain('Bezoekers krijgen dan ‘niet gevonden’ op /nieuws/clubkampioenschappen.')
        ->toContain('1 pagina linkt ernaar en 1 redirect stuurt ernaartoe; die werken niet tot het terugkomt.')
        ->toContain('action="'.route('made-cms-package.news.offline', ['page' => $article], false).'"')
        ->toContain('>Ja, haal het van de site</button>')
        ->toContain('Datum bij het bericht: 15 oktober')
        ->toContain('>Wijzigen</summary>')
        ->toContain('name="dated_on" value="2026-10-15" max="2026-10-22"')
        ->not->toContain('>Publiceren</button>')
        ->not->toContain('>Inplannen</summary>');
});

it('shows the plan of the changes of a live article, which it does not offer to plan', function (): void {
    $article = settledArticle($this->overview);
    $article->forceFill(['draft_strips' => [storedStrip()], 'publish_at' => CarbonImmutable::parse('2026-11-01 09:00')])->save();

    expect(publishCard($article))
        ->toContain('Live sinds 15 oktober')
        ->toContain('Wijzigingen in het concept gaan op 1 november om 09:00 live.')
        ->toContain('>Moment wijzigen</summary>')
        ->toContain('>Planning weghalen</button>')
        ->toContain('>Van de site halen</summary>');
});

it('offers an article taken off the site to come back, keeping its date', function (): void {
    $article = settledArticle($this->overview);
    TakeArticleOffline::run($article);

    expect(publishCard($article))
        ->toContain('Van de site gehaald')
        ->toContain('Bezoekers zien dit bericht niet meer. Publiceer het weer, nu of op een moment.')
        ->toContain('>Publiceren</button>')
        ->toContain('>Inplannen</summary>')
        ->toContain('Datum bij het bericht: 15 oktober')
        ->toContain('>Wijzigen</summary>')
        ->not->toContain('>Van de site halen</summary>');
});

it('says an article taken off the site comes back at its moment, as its date stays', function (): void {
    $article = settledArticle($this->overview);
    TakeArticleOffline::run($article);
    $article->forceFill(['publish_at' => CarbonImmutable::parse('2026-11-01 09:00')])->save();

    expect(publishCard($article))
        ->toContain('Komt terug op 1 november om 09:00')
        ->toContain('Datum bij het bericht: 15 oktober');
});

it('features the article at once with a switch, which says where that puts it', function (): void {
    $article = settledArticle($this->overview);
    $id = $article->id;

    expect(publishCard($article))
        ->toContain('<span class="publiceer-kop" id="made-cms-uitgelicht">Uitgelicht</span>')
        ->toContain('<span class="veld-hint" id="made-cms-uitgelicht-hint">Aan betekent: bovenaan op /nieuws, boven nieuwere berichten.</span>')
        ->toContain('<form class="publiceer-uitgelicht" method="post" action="/made-cms/news/'.$id.'/featured">')
        ->toContain('<input type="hidden" name="featured" value="1">')
        ->toContain('<input type="hidden" name="back" value="article">')
        ->toContain('<button type="submit" class="schakel" role="switch" aria-checked="false" aria-labelledby="made-cms-uitgelicht" aria-describedby="made-cms-uitgelicht-hint"></button>');
});

it('says a featured article stands at the top, or will once it appears', function (): void {
    $live = settledArticle($this->overview, ['featured' => true]);
    $draft = Page::factory()->article($this->overview)->featured()->withDraft([storedStrip()])->at('/nieuws/concept')->create(['title' => 'Concept']);

    expect(publishCard($live))
        ->toContain('Staat bovenaan op /nieuws, boven nieuwere berichten.')
        ->toContain('<input type="hidden" name="featured" value="0">')
        ->toContain('aria-checked="true"')
        ->and(publishCard($draft))
        ->toContain('Komt bovenaan op /nieuws zodra het verschijnt.');
});

it('says once what the card did right before', function (): void {
    $article = settledArticle($this->overview);

    $this->withSession(['made-cms-package.article_publication' => ['id' => $article->id, 'change' => 'offline']]);

    expect(publishCard($article))->toContain('Van de site gehaald. Publiceer het weer wanneer je wilt.');
});

it('opens the form of a refused moment or date again, with what was typed', function (): void {
    $article = settledArticle($this->overview);

    $this->withSession(['_old_input' => ['publish_at' => '2026-10-01T09:00', 'dated_on' => '2026-12-01']])
        ->withSession(['errors' => (new ViewErrorBag)->put('default', new MessageBag([
            'dated_on' => ['Kies vandaag of een dag ervoor.'],
        ]))]);

    expect(publishCard($article))
        ->toContain('<details class="openklap" open>')
        ->toContain('name="dated_on" value="2026-12-01"')
        ->toContain('Kies vandaag of een dag ervoor.');
});

it('says which version of an article taken off the site was live last, without putting that one back', function (): void {
    $article = settledArticle($this->overview);
    PageVersion::factory()->create(['page_id' => $article->id, 'number' => 1, 'published_at' => CarbonImmutable::parse('2026-10-15 10:12')]);
    PageVersion::factory()->create(['page_id' => $article->id, 'number' => 2, 'published_at' => CarbonImmutable::parse('2026-10-20 14:12')]);
    TakeArticleOffline::run($article);

    $screen = articleScreen($article);

    expect($screen)->toContain('Versie 2 · 20 oktober, 14:12 · stond laatst live')
        ->not->toContain('nu live')
        ->not->toContain('/made-cms/pages/'.$article->id.'/versions/2/restore')
        ->toContain('/made-cms/pages/'.$article->id.'/versions/1/restore');
});

it('says an article taken off the site without versions gets one at its next publication', function (): void {
    $article = settledArticle($this->overview);
    TakeArticleOffline::run($article);

    expect(articleScreen($article))->toContain('Nog geen versies. De volgende publicatie wordt versie 1.')
        ->not->toContain('Nog niet gepubliceerd. Elke publicatie');
});

it('offers to duplicate an article before the way into the edit shell', function (): void {
    $article = settledArticle($this->overview);

    $screen = articleScreen($article);
    $duplicate = '<form method="post" action="/made-cms/pages/'.$article->id.'/duplicate">';

    expect($screen)->toContain($duplicate)
        ->toContain('<button type="submit" class="knop stil">Dupliceren</button>')
        ->and(strpos($screen, $duplicate))->toBeLessThan(strpos($screen, 'Bewerken op de site</a>'));
});

it('says why a copy was not made in the head of the screen', function (): void {
    $article = settledArticle($this->overview);

    $this->withSession(['errors' => (new ViewErrorBag)->put('default', new MessageBag(['duplicate' => 'Er is geen kopie gemaakt.']))]);

    expect(articleScreen($article))->toContain('<p class="veld-fout" role="alert">Er is geen kopie gemaakt.</p>');
});

it('says in its last card what deleting an article does, in each state', function (Closure $article, string $text): void {
    $article = $article($this->overview);
    $screen = articleScreen($article);

    expect($screen)
        ->toContain('<h2 id="made-cms-weghalen">Verwijderen</h2>')
        ->toContain('<p class="kaart-tekst">'.$text.'</p>')
        ->toContain('<a class="knop stil" href="/made-cms/news/'.$article->id.'?delete=')
        ->not->toContain('Verbergen')
        ->and(strrpos($screen, 'class="kaart'))->toBeGreaterThan(strpos($screen, 'Wat er eerder gebeurde'));
})->with([
    'live' => [
        fn (Page $overview): Page => settledArticle($overview),
        'Verwijderen haalt het bericht helemaal weg. Het staat in Google en kan gedeeld zijn, dus we vragen eerst waar bezoekers van /nieuws/clubkampioenschappen heen moeten. Het blijft 30 dagen terug te zetten. Tijdelijk weg? Gebruik dan Van de site halen bij Publiceren.',
    ],
    'taken off the site' => [
        fn (Page $overview): Page => TakeArticleOffline::run(settledArticle($overview)),
        'Verwijderen haalt het bericht helemaal weg. Het stond op de site en kan gedeeld zijn, dus we vragen eerst waar bezoekers van /nieuws/clubkampioenschappen heen moeten. Het blijft 30 dagen terug te zetten.',
    ],
    'a draft' => [
        fn (Page $overview): Page => Page::factory()->article($overview)->at('/nieuws/concept')->create(),
        'Verwijderen haalt het bericht helemaal weg. Bezoekers hebben het nog niet gezien, dus er is geen adres dat moet doorsturen. Het blijft 30 dagen terug te zetten.',
    ],
    'planned' => [
        fn (Page $overview): Page => Page::factory()->article($overview)->scheduledAt(CarbonImmutable::parse('2026-11-01 09:00'))
            ->withDraft([storedStrip()])->at('/nieuws/gepland')->create(),
        'Verwijderen haalt het bericht helemaal weg en de planning vervalt. Bezoekers hebben het nog niet gezien, dus er is geen adres dat moet doorsturen. Het blijft 30 dagen terug te zetten.',
    ],
]);

it('counts what points at an article in the card that deletes it', function (): void {
    $article = settledArticle($this->overview);
    useStripTypes();
    $link = Link::factory()->toPage($article)->create();
    $teams = Page::factory()->published()->at('/teams')
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Lees meer', 'link' => ['link' => $link->id]]], id: 'a')])->create();
    SyncLinkUsage::run($teams);

    expect(articleScreen($article))->toContain('Verwijderen haalt het bericht helemaal weg, maar 1 pagina wijst hierheen. We vragen eerst waar bezoekers heen moeten en maken die redirect voor je aan. Het blijft 30 dagen terug te zetten. Tijdelijk weg? Gebruik dan Van de site halen bij Publiceren.');
});

it('asks where the visitors of a live article go, proposing the overview page, with the pages and the articles apart', function (): void {
    $article = settledArticle($this->overview);
    $teams = Page::factory()->published()->at('/teams')->create(['title' => 'Teams']);
    $other = Page::factory()->article($this->overview)->published()->at('/nieuws/open-dag')->create(['title' => 'Open *dag*']);
    Page::factory()->article($this->overview)->at('/nieuws/concept')->create(['title' => 'Concept']);

    $screen = (string) $this->get('made-cms/news/'.$article->id.'?delete=ask')->assertOk()->getContent();

    expect($screen)
        ->toContain('<dialog class="weghaaldialoog" id="made-cms-weghalen-dialoog"')
        ->toContain('data-close="/made-cms/news/'.$article->id.'#made-cms-weghalen"')
        ->toContain('De clubkampioenschappen 2026 verwijderen · stap 1 van 2')
        ->toContain('<form method="get" action="/made-cms/news/'.$article->id.'#made-cms-weghalen-dialoog" data-weghalen-keuze>')
        ->toContain('<input type="radio" name="to" value="'.$this->overview->id.'" checked autofocus>')
        ->toContain('Nieuws, het overzicht van de berichten')
        ->toContain('Ons voorstel. Bezoekers landen op de lijst waarin dit bericht stond.')
        ->toContain('Een andere pagina of een ander bericht')
        ->toContain('aria-label="Andere pagina of ander bericht"')
        ->toContain('<optgroup label="Pagina’s">')
        ->toContain('<option value="'.$teams->id.'">Teams · /teams</option>')
        ->toContain('<optgroup label="Berichten">')
        ->toContain('<option value="'.$other->id.'">Open dag · /nieuws/open-dag</option>')
        ->not->toContain('Concept · /nieuws/concept');
});

it('proposes the page above the overview page while that one is a draft', function (): void {
    Page::query()->whereKey($this->overview->id)->toBase()->update(['status' => 'draft']);
    $home = Page::factory()->published()->at('/')->create(['title' => 'Home']);
    $article = settledArticle($this->overview);

    expect((string) $this->get('made-cms/news/'.$article->id.'?delete=ask')->getContent())
        ->toContain('<input type="radio" name="to" value="'.$home->id.'" checked autofocus>')
        ->toContain('Home, de startpagina')
        ->toContain('Ons voorstel. Boven dit bericht ligt geen gepubliceerde pagina.')
        ->not->toContain('het overzicht van de berichten');
});

it('says what deleting a live article does, with and without a destination', function (): void {
    $article = settledArticle($this->overview);

    expect((string) $this->get('made-cms/news/'.$article->id.'?delete=confirm&to='.$this->overview->id)->getContent())
        ->toContain('De clubkampioenschappen 2026 verwijderen · stap 2 van 2')
        ->toContain('De clubkampioenschappen 2026 verwijderen?')
        ->toContain('Het oude adres blijft werken: wie er straks nog komt, gaat naar Nieuws.')
        ->toContain('/nieuws/clubkampioenschappen stuurt permanent door naar /nieuws (301).')
        ->toContain('Het bericht verdwijnt uit Nieuws. 30 dagen terug te zetten, daarna is het echt weg.')
        ->toContain('<form method="post" action="/made-cms/pages/'.$article->id.'">')
        ->toContain('<input type="hidden" name="destination" value="'.$this->overview->id.'">')
        ->toContain('>Ja, verwijderen</button>')
        ->toContain('href="/made-cms/news/'.$article->id.'?delete=ask&amp;to='.$this->overview->id.'#made-cms-weghalen-dialoog"')
        ->and((string) $this->get('made-cms/news/'.$article->id.'?delete=confirm&to=none')->getContent())
        ->toContain('Je stuurt niet door: wie het oude adres gebruikt, krijgt een dichte deur.')
        ->toContain('/nieuws/clubkampioenschappen wordt een dichte deur.')
        ->toContain('<input type="hidden" name="destination" value="">');
});

it('deletes a draft article with one confirmation', function (): void {
    $article = Page::factory()->article($this->overview)->at('/nieuws/concept')->create(['title' => 'Concept']);

    expect(articleScreen($article))->toContain('href="/made-cms/news/'.$article->id.'?delete=confirm#made-cms-weghalen-dialoog"')
        ->and((string) $this->get('made-cms/news/'.$article->id.'?delete=confirm')->getContent())
        ->toContain('Concept verwijderen</span>')
        ->toContain('Dit bericht stond nog niet op de site en niets wijst ernaar. Er hoeft dus niets doorgestuurd te worden.')
        ->toContain('Concept verdwijnt uit Nieuws. Het stond nog niet op de site.')
        ->toContain('30 dagen terug te zetten, daarna is het echt weg.')
        ->not->toContain('stap 1 van 2');
});

it('reads as many queries for the screen of an article with more articles beside it', function (): void {
    noteRunningVersion();
    $article = settledArticle($this->overview);
    $queries = 0;
    DB::listen(function (QueryExecuted $query) use (&$queries): void {
        $queries++;
    });
    $count = function () use (&$queries, $article): int {
        $queries = 0;
        articleScreen($article);

        return $queries;
    };

    $few = $count();
    Page::factory()->article($this->overview)->published()->withStrips([storedStrip()])->count(20)->create()
        ->each(fn (Page $page) => $page->route()->create(['path' => '/nieuws/bericht-'.$page->id]));

    expect($count())->toBe($few);
});

it('names the screen of its articles after the label the site gives its collection', function (): void {
    useCollectionsWith(new InlineCollection('nieuws', name: 'Blog'));
    $former = Editor::factory()->withRoles(Role::SeoSpecialist)->create(['name' => 'Sem de Vries']);
    $article = settledArticle($this->overview, ['author_id' => $former->id]);

    expect(articleScreen($article))
        ->toContain('<a href="/made-cms/news">Blog</a>')
        ->toContain('Sem de Vries (opent Blog niet meer)')
        ->and((string) $this->get('made-cms/news/'.$article->id.'?delete=confirm&to=none')->getContent())
        ->toContain('Het bericht verdwijnt uit Blog. 30 dagen terug te zetten, daarna is het echt weg.');
});
