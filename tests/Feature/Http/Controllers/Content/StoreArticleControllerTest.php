<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    useCollections();
    $this->overview = newsOverview();
    $this->editor = Editor::factory()->withRoles(Role::ContentManager)->create();
    $this->actingAs($this->editor, 'made-cms');
});

it('creates the article as a draft and shows Klaar', function (): void {
    $photo = Media::factory()->create();

    $response = $this->from('/made-cms/news/new')->post('made-cms/news', [
        'title' => 'De *open* dag',
        'slug' => '',
        'photo' => (string) $photo->id,
        'summary' => 'Kom een balletje slaan.',
    ]);

    $article = Page::query()->articles('nieuws')->with('route')->sole();

    $response->assertRedirect('/made-cms/news/new')
        ->assertSessionHas('made-cms-package.article_created', $article->id);

    expect($article->title)->toBe('De *open* dag')
        ->and($article->route?->path)->toBe('/nieuws/de-open-dag')
        ->and($article->author_id)->toBe($this->editor->id)
        ->and($article->photo_id)->toBe($photo->id)
        ->and($article->summary)->toBe('Kom een balletje slaan.');
});

it('creates an article without a photo and a summary', function (): void {
    $this->post('made-cms/news', ['title' => 'Open dag', 'slug' => 'open', 'photo' => '', 'summary' => ''])
        ->assertRedirect('/made-cms/news/new');

    $article = Page::query()->articles('nieuws')->with('route')->sole();

    expect($article->route?->path)->toBe('/nieuws/open')
        ->and($article->photo_id)->toBeNull()
        ->and($article->summary)->toBeNull();
});

it('gives the article the category the editor chose, or none', function (Closure $choice, ?string $category): void {
    Category::factory()->named('Clubnieuws')->create();
    Category::factory()->named('Jeugd')->create();

    $this->post('made-cms/news', ['title' => 'Open dag', 'category' => $choice()])->assertRedirect('/made-cms/news/new');

    expect(Page::query()->articles('nieuws')->sole()->category?->name)->toBe($category);
})->with([
    'a category' => [fn (): string => (string) Category::query()->withSlug('jeugd')->sole()->id, 'Jeugd'],
    'none' => [fn (): string => 'none', null],
    'nothing, as without categories' => [fn (): string => '', null],
]);

it('refuses a category that is gone meanwhile, back at the steps with what the editor typed', function (): void {
    $this->from('/made-cms/news/new')->post('made-cms/news', ['title' => 'Open dag', 'summary' => 'Kom langs.', 'category' => (string) missingId()])
        ->assertRedirect('/made-cms/news/new')
        ->assertSessionHasErrors(['category' => 'Die categorie is er niet meer. Kies een andere.'])
        ->assertSessionHasInput('summary', 'Kom langs.');

    expect(Page::query()->articles()->count())->toBe(0);
});

it('refuses a field with what the editor typed, and stores nothing', function (array $input, string $field, string $error): void {
    $this->from('/made-cms/news/new')->post('made-cms/news', [...['title' => 'Open dag', 'slug' => '', 'summary' => 'Kom langs.'], ...$input])
        ->assertRedirect('/made-cms/news/new')
        ->assertSessionHasErrors([$field => $error])
        ->assertSessionHasInput('summary', $input['summary'] ?? 'Kom langs.');

    expect(Page::query()->articles()->count())->toBe(0);
})->with([
    'no title' => [['title' => ''], 'title', 'Geef het bericht eerst een titel. Aanpassen kan later altijd nog.'],
    'a long title' => [['title' => str_repeat('a', 121)], 'title', 'Houd de titel korter dan 120 tekens.'],
    'a slug that leaves nothing' => [['slug' => '???'], 'slug', 'Een adres bestaat uit kleine letters, cijfers en streepjes, zoals open-dag.'],
    'a long slug' => [['slug' => str_repeat('a', 121)], 'slug', 'Een adres bestaat uit kleine letters, cijfers en streepjes, zoals open-dag.'],
    'a photo that is no id' => [['photo' => 'foto'], 'photo', 'Kies een foto uit Media.'],
    'a long summary' => [['summary' => str_repeat('a', 156)], 'summary', 'Houd de samenvatting op hooguit 155 tekens, zoveel als Google van een omschrijving toont.'],
    'a category that is no id' => [['category' => 'jeugd'], 'category', 'Kies een categorie uit de lijst.'],
]);

it('takes a summary that only holds spaces too many', function (): void {
    $this->post('made-cms/news', ['title' => 'Open dag', 'summary' => str_repeat('a ', 70).str_repeat(' ', 100)])
        ->assertRedirect('/made-cms/news/new')
        ->assertSessionHasNoErrors();

    expect(Page::query()->articles()->sole()->summary)->toBe(trim(str_repeat('a ', 70)));
});

it('refuses a photo a shared link cannot show, with the reason', function (Closure $photo, string $error): void {
    $this->from('/made-cms/news/new')->post('made-cms/news', ['title' => 'Open dag', 'photo' => (string) $photo()])
        ->assertSessionHasErrors(['photo' => $error])
        ->assertSessionHasInput('title', 'Open dag');

    expect(Page::query()->articles()->count())->toBe(0);
})->with([
    'a document' => [fn (): int => Media::factory()->document()->create()->id, 'Dit bestand is geen afbeelding. Kies een foto.'],
    'a file that is gone' => [fn (): int => missingId(), 'Deze foto staat niet meer in Media. Kies een andere.'],
]);

it('proposes the first free address when the address is taken, and keeps the photo and the summary', function (): void {
    Page::factory()->article($this->overview)->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);
    $photo = Media::factory()->create();

    $this->from('/made-cms/news/new')->post('made-cms/news', ['title' => 'Open dag', 'slug' => '', 'photo' => (string) $photo->id, 'summary' => 'Kom langs.'])
        ->assertSessionHasErrors(['slug' => 'Dat adres heeft al een andere pagina of een ander bericht. We vulden een vrij adres in: maak het bericht zo aan, of pas het aan.'])
        ->assertSessionHasInput(['title' => 'Open dag', 'slug' => 'open-dag-2', 'photo' => (string) $photo->id, 'summary' => 'Kom langs.']);

    $this->get('/made-cms/news/new')
        ->assertSee('value="open-dag-2"', false)
        ->assertSee('data-slug-veld data-open', false)
        ->assertSee('<input type="hidden" name="photo" value="'.$photo->id.'" data-slot="share-value">', false)
        ->assertSee('>Kom langs.</textarea>', false)
        ->assertSee('We vulden een vrij adres in');

    expect(Page::query()->articles()->count())->toBe(1);
});

it('goes to the news screen while no page lists the articles', function (): void {
    $this->overview->update(['type' => null]);

    $this->post('made-cms/news', ['title' => 'Open dag'])->assertRedirect('/made-cms/news');

    expect(Page::query()->articles()->count())->toBe(0);
});

it('goes to the news screen while the site has no collection', function (): void {
    useCollectionsWith();

    $this->post('made-cms/news', ['title' => 'Open dag'])->assertRedirect('/made-cms/news');

    expect(Page::query()->articles()->count())->toBe(0);
});

it('is refused to an editor who does not open the news screen, and sends a guest to the login', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->post('made-cms/news', ['title' => 'Open dag'])
        ->assertForbidden();

    auth('made-cms')->logout();

    $this->post('made-cms/news', ['title' => 'Open dag'])->assertRedirect(route('made-cms-package.login'));

    expect(Page::query()->articles()->count())->toBe(0);
});
