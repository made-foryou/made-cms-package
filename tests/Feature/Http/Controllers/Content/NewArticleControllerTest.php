<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\CreateArticle;
use Made\CmsPackage\Content\Data\NewArticle;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Tests\Fixtures\Collections\InlineCollection;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl', 'app.name' => 'TTV Merwestad']);
    useCollections();
    $this->overview = newsOverview();
    $this->editor = Editor::factory()->withRoles(Role::ContentManager)->create();
});

function newArticleScreen(array $session = []): string
{
    return (string) test()->actingAs(test()->editor, 'made-cms')
        ->withSession($session)
        ->get('made-cms/news/new')
        ->assertOk()
        ->getContent();
}

/**
 * An article the steps just created, as CreateArticle makes it.
 */
function createdArticle(?int $photoId = null, ?string $summary = null, ?int $categoryId = null): Page
{
    return CreateArticle::run(new NewArticle('nieuws', 'De *open* dag', null, $photoId, $summary, $categoryId, test()->editor->id));
}

it('opens Nieuw bericht at its own address', function (): void {
    expect(route('made-cms-package.news.create', [], false))->toBe('/made-cms/news/new')
        ->and(route('made-cms-package.news.store', [], false))->toBe('/made-cms/news');
});

it('opens for the roles that open the news screen, and for no other', function (Role $role): void {
    $response = $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')->get('made-cms/news/new');

    if (in_array(Screen::News, $role->screens(), true)) {
        $response->assertOk()->assertSee('<h1 id="made-cms-titel">Hoe heet het bericht?</h1>', false);
    } else {
        $response->assertForbidden();
    }
})->with(Role::cases());

it('sends a guest to the login page', function (): void {
    $this->get('made-cms/news/new')->assertRedirect(route('made-cms-package.login'));
});

it('is never stored by a cache, framed or indexed', function (): void {
    $this->actingAs($this->editor, 'made-cms')->get('made-cms/news/new')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('says the screen is coming while the site has no collection', function (): void {
    useCollectionsWith();

    $this->actingAs($this->editor, 'made-cms')->get('made-cms/news/new')
        ->assertOk()
        ->assertSee('wordt nog gebouwd');
});

it('goes to the news screen while no page lists the articles, which says how to make one', function (): void {
    $this->overview->update(['type' => null]);

    $this->actingAs($this->editor, 'made-cms')->get('made-cms/news/new')->assertRedirect('/made-cms/news');
});

it('asks the title and the address, then the photo and the summary, in two steps of one form', function (): void {
    expect(newArticleScreen())
        ->toContain('<title>Nieuw bericht · TTV Merwestad</title>')
        ->toContain('<a href="/made-cms/news">Nieuws</a>')
        ->toContain('<span class="kruimel-hier">Nieuw bericht</span>')
        ->toContain('<form class="formulier" method="post" action="/made-cms/news" data-wizard>')
        ->toContain('data-tekst-1="Stap 1 van 2" data-tekst-2="Stap 2 van 2"')
        ->toContain('<fieldset class="stapvak" data-stap="1">')
        ->toContain('De titel staat boven het bericht, in de lijst en in Google. Het adres maken we ervan.')
        ->toContain('name="title" value="" autocomplete="off" placeholder="Bijvoorbeeld: Open dag op zondag 28 september"')
        ->toContain('<span class="adres">ttvmerwestad.nl/nieuws/<strong data-slug-preview></strong></span>')
        ->toContain('<a class="tekstlink" href="/made-cms/news">Toch niet</a>')
        ->toContain('<fieldset class="stapvak" data-stap="2" data-share data-config=')
        ->toContain('<h2>Wat zien bezoekers in de lijst?</h2>')
        ->toContain('Een foto en één of twee zinnen voor de lijst met berichten op /nieuws. Beide mogen leeg blijven.')
        ->toContain('<button type="submit" class="knop" data-slot="share-save">Bericht aanmaken</button>')
        ->toContain('Je maakt een concept. Bezoekers zien nog niets.')
        ->not->toContain('name="category"');
});

it('asks the category in the first step, the one used most chosen and none last', function (): void {
    $club = Category::factory()->named('Clubnieuws')->atPosition(1)->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(2)->create();
    Page::factory()->article($this->overview)->inCategory($youth)->count(2)->create();
    Page::factory()->article($this->overview)->inCategory($club)->create();

    $html = newArticleScreen();
    $step = str($html)->between('data-stap="1"', 'data-stap="2"')->toString();
    preg_match_all('/<input type="radio" name="category" value="([^"]*)"( checked)?>\s*<span>([^<]*)<\/span>/', $step, $choices);

    expect($step)
        ->toContain('<legend>Categorie</legend>')
        ->toContain('Bezoekers zien de categorie bij het bericht. Jeugd staat voor, omdat je die het meest gebruikt. Veranderen kan later altijd nog.')
        ->and($choices[1])->toBe([(string) $club->id, (string) $youth->id, 'none'])
        ->and($choices[3])->toBe(['Clubnieuws', 'Jeugd', 'Geen categorie'])
        ->and($choices[2])->toBe(['', ' checked', '']);
});

it('chooses the first category while none has articles, without saying it is used most', function (): void {
    $club = Category::factory()->named('Clubnieuws')->atPosition(1)->create();
    Category::factory()->named('Jeugd')->atPosition(2)->create();

    expect(newArticleScreen())
        ->toContain('<input type="radio" name="category" value="'.$club->id.'" checked>')
        ->toContain('Bezoekers zien de categorie bij het bericht. Veranderen kan later altijd nog.')
        ->not->toContain('omdat je die het meest gebruikt');
});

it('keeps the category the editor chose after a refusal, and its error in the first step', function (): void {
    Category::factory()->named('Clubnieuws')->create();
    $this->actingAs($this->editor, 'made-cms')->from('/made-cms/news/new')
        ->post('made-cms/news', ['title' => 'Open dag', 'category' => 'none', 'summary' => str_repeat('a', 156)]);

    expect(newArticleScreen())->toContain('<input type="radio" name="category" value="none" checked>');

    $this->from('/made-cms/news/new')->post('made-cms/news', ['title' => 'Open dag', 'category' => (string) missingId()]);

    expect(str(newArticleScreen())->between('data-stap="1"', 'data-stap="2"')->toString())
        ->toContain('<p class="veld-fout" id="made-cms-category-fout">Die categorie is er niet meer. Kies een andere.</p>');
});

it('shows a sketch of the article in the list, which follows the title and the summary', function (): void {
    $html = newArticleScreen();

    expect($html)
        ->toContain('<span class="deellink-domein">Verschijnt bij publicatie</span>')
        ->toContain('<span class="deellink-omschrijving" data-slot="share-description" hidden')
        ->toContain('data-slot="share-no-description">Zonder samenvatting toont de lijst het begin van de tekst.</span>')
        ->toContain('<span class="schetskaart-foto" data-slot="share-preview" hidden')
        ->toContain('Zo ongeveer staat het bericht in de lijst op /nieuws. Hoe de lijst er precies uitziet, bepaalt de site.');

    $config = shareConfigIn($html);

    expect($config['submit'])->toBe('always')
        ->and($config['follow'])->toBe(['title' => 'title', 'description' => 'summary', 'emphasis' => '\*([^\s*](?:[^*]*[^\s*])?)\*'])
        ->and($config['focal'])->toBeTrue()
        ->and($config['fit'])->toMatchArray(['width' => 1200, 'height' => 630])
        ->and($config['value'])->toBeNull();
});

it('gives the photo field of the media library, with the picker and the crop step after the form', function (): void {
    $html = newArticleScreen();

    expect($html)
        ->toContain('<input type="hidden" name="photo" value="" data-slot="share-value">')
        ->toContain('<span class="deelveld-label" id="made-cms-foto-label">Foto</span>')
        ->toContain('Sleep een foto hierheen, of kies er een. Liggend werkt het best.')
        ->toContain('data-slot="share-pick">Kies uit Media</button>')
        ->toContain('data-slot="share-upload-button">Upload een foto</button>')
        ->toContain('data-media-picker')
        ->toContain('data-media-crop')
        ->toContain('/share.js')
        ->and(strpos($html, 'data-media-picker'))->toBeGreaterThan((int) strpos($html, '</form>'))
        ->and(shareConfigIn($html)['texts']['place'])->toBe('Nieuw bericht');
});

it('says what a shared link shows without a photo, measuring a photo as a link shows it', function (): void {
    config(['made-cms-package.meta.share_image' => 'http://localhost/standaard.jpg']);
    $html = newArticleScreen();

    expect($html)->toContain('<span class="melding-tekst">Zonder foto toont een gedeelde link de standaardafbeelding van de site.</span>')
        ->and(shareConfigIn($html))->toMatchArray(['fallback' => null, 'fallback_notice' => 'default'])
        ->and(shareConfigIn($html)['fit'])->toMatchArray(['width' => 1200, 'height' => 630]);
});

it('counts the summary against what Google shows of a description', function (): void {
    expect(newArticleScreen())
        ->toContain('data-teller="summary" data-limit="155" data-tekst=":count van :limit tekens." data-tekst-leeg="Leeg: de lijst toont dan het begin van de tekst." data-tekst-lang=":count van :limit tekens. Dat is te lang: maak hem korter.">Leeg: de lijst toont dan het begin van de tekst.</p>');
});

it('shows again what the editor chose after a refusal: the title in the sketch, the photo and the summary', function (): void {
    $photo = Media::factory()->create(['name' => 'clubavond', 'alt' => 'Leden aan de tafels']);

    $html = newArticleScreen([
        '_old_input' => ['title' => 'De *open* dag', 'slug' => 'open-dag-2', 'photo' => (string) $photo->id, 'summary' => 'Kom   langs.'],
    ]);

    expect($html)
        ->toContain('<span class="deellink-titel" data-slot="share-title">De <em>open</em> dag</span>')
        ->toContain('<input type="hidden" name="photo" value="'.$photo->id.'" data-slot="share-value">')
        ->toContain('data-slot="share-name">clubavond.')
        ->toContain('<span class="schetskaart-foto" data-slot="share-preview">')
        ->toContain('>Kom   langs.</textarea>')
        ->toContain('>10 van 155 tekens.</p>')
        ->toContain('data-slug-veld data-open');
});

it('starts the photo field empty after the photo was refused, its error saying why', function (): void {
    $document = Media::factory()->document()->create();

    $this->actingAs($this->editor, 'made-cms')
        ->from('/made-cms/news/new')
        ->post('made-cms/news', ['title' => 'Open dag', 'photo' => (string) $document->id]);

    $html = (string) $this->get('/made-cms/news/new')->getContent();

    expect($html)
        ->toContain('<input type="hidden" name="photo" value="" data-slot="share-value">')
        ->toContain('<div class="melding alarm" role="alert">')
        ->toContain('<strong>Deze foto kan niet bij het bericht.</strong> Dit bestand is geen afbeelding. Kies een foto.');
});

it('shows Klaar once, right after the steps created the article', function (): void {
    $this->actingAs($this->editor, 'made-cms')->post('made-cms/news', ['title' => 'De *open* dag'])->assertRedirect('/made-cms/news/new');
    $article = Page::query()->articles('nieuws')->sole();

    $html = (string) $this->get('made-cms/news/new')->assertOk()->getContent();

    expect($html)
        ->toContain('<h1 id="made-cms-titel">Je bericht staat klaar, nog zonder tekst en nog niet zichtbaar.</h1>')
        ->toContain('“De open dag” staat als concept op /nieuws/de-open-dag. Bezoekers zien het pas als je het publiceert of inplant.')
        ->toContain('<a class="knop" href="/made-cms/pages/'.$article->id.'/edit">Nu schrijven op de site</a>')
        ->toContain('<a class="knop stil" href="/made-cms/news/'.$article->id.'">Naar het bericht</a>')
        ->toContain('<a class="tekstlink" href="/made-cms/news#made-cms-bericht-'.$article->id.'">Later</a>')
        ->toContain('Open het bericht op de site: het begint al met Hero.')
        ->and(strpos($html, 'Nu schrijven op de site'))->toBeLessThan(strpos($html, 'Naar het bericht'))
        ->and(strpos($html, 'Naar het bericht'))->toBeLessThan(strpos($html, '>Later</a>'))
        ->and((string) $this->get('made-cms/news/new')->getContent())->toContain('Hoe heet het bericht?');
});

it('says on Klaar the category the article got', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $article = createdArticle(categoryId: $youth->id);

    expect(newArticleScreen(['made-cms-package.article_created' => $article->id]))
        ->toContain('“De open dag” staat als concept op /nieuws/de-open-dag, in de categorie Jeugd. Bezoekers zien het pas als je het publiceert of inplant.');
});

it('says on Klaar what the list misses without a photo or a summary', function (?bool $photo, ?bool $summary, ?string $missing): void {
    $article = createdArticle($photo ? Media::factory()->create()->id : null, $summary ? 'Kom langs.' : null);

    $html = newArticleScreen(['made-cms-package.article_created' => $article->id]);

    if ($missing === null) {
        expect($html)->not->toContain('<div class="melding let" role="status">');
    } else {
        expect($html)->toContain('<div class="melding let" role="status">')->toContain($missing);
    }
})->with([
    'both missing' => [false, false, '<strong>Nog geen foto en geen samenvatting.</strong> In de lijst staat straks een leeg vlak waar de foto hoort, met het begin van je tekst eronder. Je vult ze aan bij het bericht, onder In de lijst.'],
    'no photo' => [false, true, '<strong>Nog geen foto.</strong> In de lijst staat straks een leeg vlak waar de foto hoort. Je kiest een foto bij het bericht, onder In de lijst.'],
    'no summary' => [true, false, '<strong>Nog geen samenvatting.</strong> De lijst toont straks het begin van je tekst. Schrijven kan bij het bericht, onder In de lijst.'],
    'nothing missing' => [true, true, null],
]);

it('says on Klaar how to fill an article that starts without strips', function (): void {
    useCollectionsWith(new InlineCollection('nieuws'));
    $article = createdArticle();

    expect(newArticleScreen(['made-cms-package.article_created' => $article->id]))
        ->toContain('Open het bericht op de site en vul het met stroken: tekst, foto’s en knoppen.')
        ->toContain('Liever op een later moment online? Kies dan Inplannen bij het bericht.');
});

it('shows the steps again when the article it just created is gone', function (): void {
    $article = createdArticle();
    $article->delete();

    expect(newArticleScreen(['made-cms-package.article_created' => $article->id]))
        ->toContain('Hoe heet het bericht?');
});

it('speaks English to an editor in English', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);

    expect(newArticleScreen())
        ->toContain('<h1 id="made-cms-titel">What is the article called?</h1>')
        ->toContain('Choose from Media')
        ->toContain('Create the article');
});

/**
 * The config of share.js on the second step.
 *
 * @return array<string, mixed>
 */
function shareConfigIn(string $html): array
{
    preg_match('/data-stap="2" data-share data-config="([^"]*)"/', $html, $match);

    return json_decode(html_entity_decode($match[1] ?? '', ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);
}
