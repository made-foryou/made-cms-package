<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useCollections();
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/**
 * The screen Categorieën as the editor sees it, at an address.
 */
function categoriesScreenAt(string $query = ''): string
{
    return (string) test()->get('made-cms/news/categories'.$query)->assertOk()->getContent();
}

/**
 * The card of a category, from its opening tag to its end.
 */
function categoryCardIn(string $html, Category $category): string
{
    return str($html)->after('id="made-cms-categorie-'.$category->id.'"')->before('</li>')->value();
}

/**
 * Three categories in their order, with two articles in Clubnieuws (live and a draft), one in Jeugd and a deleted one
 * in Jeugd that counts nowhere.
 *
 * @return array{0: Category, 1: Category, 2: Category}
 */
function threeCategories(): array
{
    $club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $sponsors = Category::factory()->named('Sponsors')->atPosition(2)->create();
    $overview = newsOverview();

    Page::factory()->article($overview)->published()->inCategory($club)->create();
    Page::factory()->article($overview)->inCategory($club)->create();
    Page::factory()->article($overview)->published()->inCategory($youth)->create();
    Page::factory()->article($overview)->inCategory($youth)->deletedAt(CarbonImmutable::now())->create();

    return [$club, $youth, $sponsors];
}

it('says there are no categories yet and offers the first, which leaves the articles there are without one', function (): void {
    $html = categoriesScreenAt();

    expect($html)
        ->toContain('<h1 id="made-cms-titel">Categorieën</h1>')
        ->toContain('Met categorieën deel je berichten in. Bezoekers zien de categorie bij het bericht en filteren erop op /nieuws.')
        ->toContain('Nog geen categorieën.')
        ->toContain('Zonder categorieën staat er geen filter op /nieuws en vragen we er nergens naar.')
        ->toContain('placeholder="Bijvoorbeeld: Clubnieuws"')
        ->toContain('De berichten die er al zijn, blijven zonder categorie.')
        ->toContain('action="/made-cms/news/categories"')
        ->not->toContain('data-categories');
});

it('gives the field Nieuwe categorie the focus again after a refusal, and nothing the focus without one', function (): void {
    expect(categoriesScreenAt())->not->toContain('data-refocus');

    $errors = (new ViewErrorBag)->put('category-new', new MessageBag(['name' => 'Jeugd bestaat al. Hoofdletters tellen niet mee.']));

    expect((string) $this->withSession(['errors' => $errors])->get('made-cms/news/categories')->getContent())
        ->toMatch('/<input id="made-cms-nieuwe-categorie"[^>]*\sdata-refocus\s*>/');
});

it('lists the categories in their order, each with the articles that are not deleted', function (): void {
    [$club, $youth, $sponsors] = threeCategories();

    $html = categoriesScreenAt();

    preg_match_all('/<span class="ct-titel">([^<]*)<\/span>/', $html, $names);

    expect($names[1])->toBe(['Clubnieuws', 'Jeugd', 'Sponsors'])
        ->and($html)->toContain('3 categorieën')
        ->toContain('In deze volgorde staan ze ook in het filter op /nieuws.')
        ->toContain('Een bericht heeft hoogstens één categorie.')
        ->toContain('placeholder="Bijvoorbeeld: Uitslagen"')
        ->toContain('Komt onderaan de lijst. Verslepen kan daarna.')
        ->and(categoryCardIn($html, $club))->toContain('2 berichten')
        ->and(categoryCardIn($html, $youth))->toContain('1 bericht')
        ->toContain('aria-label="Jeugd verplaatsen, nu op plek 2 van 3"')
        ->toContain('data-move="/made-cms/news/categories/'.$youth->id.'/position"')
        ->toContain('href="/made-cms/news/categories?rename='.$youth->id.'#made-cms-categorie-'.$youth->id.'" aria-label="Jeugd hernoemen">Hernoemen</a>')
        ->toContain('href="/made-cms/news/categories?delete='.$youth->id.'#made-cms-categorie-'.$youth->id.'" aria-label="Jeugd weghalen">Weghalen</a>')
        ->and(categoryCardIn($html, $sponsors))->toContain('nog geen berichten');
});

it('hands the script what a move says, and leaves out the grip while there is one category', function (): void {
    [$club] = threeCategories();

    expect(categoriesScreenAt())
        ->toContain('data-moved=":name staat nu op plek :n van :m."')
        ->toContain('<template data-category-moved>');

    Category::query()->whereKeyNot($club->id)->each(fn (Category $category) => $category->delete());

    expect(categoryCardIn(categoriesScreenAt(), $club))->not->toContain('ct-greep')
        ->and(categoriesScreenAt())->toContain('1 categorie')
        ->not->toContain('In deze volgorde staan ze ook');
});

it('opens the name of a category from the address, without its buttons', function (): void {
    [, $youth] = threeCategories();

    $card = categoryCardIn(categoriesScreenAt('?rename='.$youth->id), $youth);

    expect($card)
        ->toContain('action="/made-cms/news/categories/'.$youth->id.'"')
        ->toContain('<input type="hidden" name="_method" value="PUT">')
        ->toContain('name="name" value="Jeugd"')
        ->toMatch('/<input id="made-cms-categorienaam-'.$youth->id.'"[^>]*\sdata-refocus\s*>/')
        ->toContain('maxlength="40"')
        ->toContain('>Opslaan</button>')
        ->toContain('href="/made-cms/news/categories#made-cms-categorie-'.$youth->id.'">Annuleren</a>')
        ->toContain('Bezoekers zien de nieuwe naam meteen bij het bericht in deze categorie.')
        ->not->toContain('>Hernoemen</a>')
        ->not->toContain('>Weghalen</a>');
});

it('asks where the articles go when a category is taken away, the other categories first and none last', function (): void {
    [$club, $youth, $sponsors] = threeCategories();

    $card = categoryCardIn(categoriesScreenAt('?delete='.$club->id), $club);

    preg_match_all('/<option value="([^"]*)"[^>]*>([^<]*)<\/option>/', $card, $options);

    expect($card)
        ->toContain('De 2 berichten in Clubnieuws gaan naar')
        ->toContain('<input type="hidden" name="_method" value="DELETE">')
        ->toContain('Dat geldt voor alle berichten: live, ingepland en concept. Daarna is Clubnieuws weg.')
        ->toContain('>Ja, weghalen</button>')
        ->toMatch('/<select id="made-cms-categorie-naar-'.$club->id.'" name="to"\s+data-refocus\s*>/')
        ->not->toContain('disabled')
        ->and($options[1])->toBe(['', (string) $youth->id, (string) $sponsors->id, 'none'])
        ->and($options[2])->toBe(['Kies een categorie', 'Jeugd', 'Sponsors', 'Geen categorie']);
});

it('asks nothing to choose for a category without articles', function (): void {
    [, , $sponsors] = threeCategories();

    $card = categoryCardIn(categoriesScreenAt('?delete='.$sponsors->id), $sponsors);

    expect($card)
        ->toContain('Sponsors weghalen?')
        ->toContain('Er staan geen berichten in. Bezoekers merken er niets van.')
        ->toContain('>Ja, weghalen</button>')
        ->not->toContain('<select')
        ->not->toContain('data-refocus');
});

it('offers only none for the last category, and says the filter leaves /nieuws', function (): void {
    $club = Category::factory()->named('Clubnieuws')->create();
    Page::factory()->article(newsOverview())->inCategory($club)->create();

    $card = categoryCardIn(categoriesScreenAt('?delete='.$club->id), $club);

    preg_match_all('/<option value="([^"]*)"([^>]*)>/', $card, $options);

    expect($options[1])->toBe(['none'])
        ->and($options[2])->toBe([' selected'])
        ->and($card)->toContain('Het bericht in Clubnieuws gaat naar')
        ->toContain('Het is je laatste categorie: daarna staat er geen filter Categorie meer op /nieuws.');
});

it('asks from the address whether a category goes into the one that has the name', function (): void {
    [$club, $youth] = threeCategories();

    $html = categoriesScreenAt('?merge='.$club->id.'&into='.$youth->id.'&name=jeugd');
    $card = categoryCardIn($html, $club);

    expect($card)
        ->toContain('Er is al een categorie Jeugd met 1 bericht. Voeg je Clubnieuws daarbij?')
        ->toContain('De 2 berichten uit Clubnieuws komen dan in Jeugd, en Clubnieuws verdwijnt uit de lijst.')
        ->toContain('<input type="hidden" name="name" value="jeugd">')
        ->toContain('<input type="hidden" name="merge" value="1">')
        ->toContain('>Samenvoegen</button>')
        ->toContain('href="/made-cms/news/categories?rename='.$club->id.'#made-cms-categorie-'.$club->id.'">Annuleren</a>')
        ->and(categoryCardIn($html, $youth))->not->toContain('Voeg je');
});

it('leaves out what its address does not know', function (string $query): void {
    threeCategories();

    expect(categoriesScreenAt($query))->not->toContain('class="ct-blok"');
})->with([
    'rename of no number' => ['?rename=jeugd'],
    'rename of a category that is not there' => ['?rename='.missingId()],
    'delete without a number' => ['?delete='],
    'merge into itself' => ['?merge=1&into=1&name=Jeugd'],
    'merge without a name' => ['?merge=1&into=2&name='],
]);

it('answers 404 for a site without news', function (): void {
    useCollectionsWith();

    $this->get('made-cms/news/categories')->assertNotFound();
});

it('opens for whoever opens the news screen, never for another editor or a guest', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms')
        ->get('made-cms/news/categories')->assertOk();

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->get('made-cms/news/categories')->assertForbidden();

    auth('made-cms')->logout();
    $this->get('made-cms/news/categories')->assertRedirect(route('made-cms-package.login'));
});
