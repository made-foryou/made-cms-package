<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Testing\TestResponse;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    $this->travelTo(CarbonImmutable::parse('2026-10-22 12:00:00'));
    useCollections();
    $this->overview = newsOverview();
    $this->writer = Editor::factory()->withRoles(Role::ContentManager)->create(['name' => 'Muriël de Graaf']);
    $this->other = Editor::factory()->withRoles(Role::Owner)->create(['name' => 'Ayla Bakker']);
    $this->actingAs($this->writer, 'made-cms');
    $this->article = Page::factory()->article($this->overview)->at('/nieuws/open-dag')
        ->create(['title' => 'Open dag', 'slug' => 'open-dag', 'author_id' => $this->writer->id, 'author_shown' => true]);
});

/**
 * @param  array<string, string>  $fields
 */
function saveArticleBasics(Page $article, array $fields): TestResponse
{
    return test()->from('/made-cms/news/'.$article->id)->put('made-cms/news/'.$article->id, [
        'title' => 'Open dag',
        'slug' => 'open-dag',
        'author_id' => (string) $article->author_id,
        'author_shown' => '1',
        ...$fields,
    ]);
}

it('saves the title, the address and the writer, back at the card, which says so once', function (): void {
    saveArticleBasics($this->article, [
        'title' => 'Open dag op *zondag*',
        'slug' => 'open-dag-zondag',
        'author_id' => (string) $this->other->id,
        'author_shown' => '0',
    ])->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-basis')->assertSessionHasNoErrors();

    $this->article->refresh();

    expect($this->article->title)->toBe('Open dag op *zondag*')
        ->and($this->article->route?->path)->toBe('/nieuws/open-dag-zondag')
        ->and($this->article->author_id)->toBe($this->other->id)
        ->and($this->article->author_shown)->toBeFalse()
        ->and($this->article->updated_by)->toBe($this->writer->id);

    expect((string) $this->get('made-cms/news/'.$this->article->id)->getContent())
        ->toContain('<span class="deelvoet-stand" role="status" data-saved-stand><span class="bol goed" aria-hidden="true"></span>Opgeslagen</span>')
        ->and((string) $this->get('made-cms/news/'.$this->article->id)->getContent())
        ->not->toContain('data-saved-stand');
});

it('gives the article another category, or takes it off', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();

    saveArticleBasics($this->article, ['category' => (string) $youth->id])->assertSessionHasNoErrors();

    expect($this->article->refresh()->category_id)->toBe($youth->id);

    saveArticleBasics($this->article, ['category' => 'none'])->assertSessionHasNoErrors();

    expect($this->article->refresh()->category_id)->toBeNull();
});

it('refuses a category that is gone meanwhile under its field, and changes nothing', function (): void {
    saveArticleBasics($this->article, ['title' => 'Andere titel', 'category' => (string) missingId()])
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-basis')
        ->assertSessionHasErrors(['category' => 'Die categorie is er niet meer. Kies een andere.']);

    expect($this->article->refresh()->title)->toBe('Open dag');
});

it('makes the address from the title when it is left empty', function (): void {
    saveArticleBasics($this->article, ['title' => 'Open dag op *zondag*', 'slug' => ''])->assertSessionHasNoErrors();

    expect($this->article->refresh()->route?->path)->toBe('/nieuws/open-dag-op-zondag');
});

it('says on the card that the old address of a live article sends its visitors on', function (): void {
    $article = Page::factory()->article($this->overview)->published()->at('/nieuws/toernooi')
        ->create(['title' => 'Toernooi', 'slug' => 'toernooi', 'author_id' => $this->writer->id]);

    saveArticleBasics($article, ['title' => 'Toernooi', 'slug' => 'toernooi-2026'])
        ->assertRedirect('/made-cms/news/'.$article->id.'#made-cms-basis');

    expect(Redirect::query()->count())->toBe(1);

    expect((string) $this->get('made-cms/news/'.$article->id)->getContent())
        ->toContain('/nieuws/toernooi stuurt nu door naar /nieuws/toernooi-2026, permanent.')
        ->not->toContain('data-saved-stand');
});

it('says the old address of an article taken off the site sends its visitors on once it is back', function (): void {
    $article = Page::factory()->article($this->overview)->datedAt(CarbonImmutable::parse('2026-10-15 09:00'))->at('/nieuws/toernooi')
        ->create(['title' => 'Toernooi', 'slug' => 'toernooi', 'author_id' => $this->writer->id]);

    saveArticleBasics($article, ['title' => 'Toernooi', 'slug' => 'toernooi-2026'])
        ->assertRedirect('/made-cms/news/'.$article->id.'#made-cms-basis');

    expect((string) $this->get('made-cms/news/'.$article->id)->getContent())
        ->toContain('/nieuws/toernooi stuurt door naar /nieuws/toernooi-2026 zodra het bericht weer live staat.')
        ->toContain('Het laatste stuk van het adres. Verander je dit, dan stuurt het oude adres door zodra het bericht weer live staat.')
        ->not->toContain('stuurt nu door');
});

it('refuses what it cannot save under its field, back at the card with what was typed', function (array $fields, string $field, string $message): void {
    saveArticleBasics($this->article, ['title' => 'Andere titel', 'author_shown' => '0', ...$fields])
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-basis')
        ->assertSessionHasErrors([$field => $message])
        ->assertSessionHasInput('author_shown', '0');

    expect($this->article->refresh())->title->toBe('Open dag')->author_shown->toBeTrue();
})->with([
    'no title' => [['title' => ''], 'title', 'Geef het bericht een titel.'],
    'a title too long' => [['title' => str_repeat('a', 121)], 'title', 'Houd de titel korter dan 120 tekens.'],
    'an address that is no address' => [['slug' => '---'], 'slug', 'Een adres bestaat uit kleine letters, cijfers en streepjes, zoals open-dag.'],
    'an address too long' => [['slug' => str_repeat('ß', 61)], 'slug', 'Houd het adres op hooguit 120 tekens. Een letter als ß of щ telt daarin als meer tekens.'],
    'a category that is no id' => [['category' => 'jeugd'], 'category', 'Kies een categorie uit de lijst.'],
]);

it('proposes a free address for one that is taken', function (): void {
    Page::factory()->article($this->overview)->at('/nieuws/toernooi')->create(['slug' => 'toernooi']);

    saveArticleBasics($this->article, ['slug' => 'toernooi'])
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-basis')
        ->assertSessionHasErrors(['slug' => 'Dat adres heeft al een andere pagina of een ander bericht. We vulden een vrij adres in: sla het zo op, of pas het aan.'])
        ->assertSessionHasInput('slug', 'toernooi-2');

    expect($this->article->refresh()->route?->path)->toBe('/nieuws/open-dag');
});

it('refuses a writer who does not open the news', function (): void {
    $seo = Editor::factory()->withRoles(Role::SeoSpecialist)->create();

    saveArticleBasics($this->article, ['author_id' => (string) $seo->id])
        ->assertSessionHasErrors(['author_id' => 'Kies een schrijver uit de lijst.']);

    saveArticleBasics($this->article, ['author_id' => (string) missingId()])
        ->assertSessionHasErrors(['author_id' => 'Kies een schrijver uit de lijst.']);

    expect($this->article->refresh()->author_id)->toBe($this->writer->id);
});

it('keeps the writer it has, also one who no longer opens the news', function (): void {
    $former = Editor::factory()->withRoles(Role::SeoSpecialist)->create();
    $this->article->forceFill(['author_id' => $former->id])->save();

    saveArticleBasics($this->article, ['title' => 'Open dag 2026', 'author_id' => (string) $former->id])->assertSessionHasNoErrors();

    expect($this->article->refresh())->title->toBe('Open dag 2026')->author_id->toBe($former->id);
});

it('refuses an editor who does not open the news, and answers 404 for a page of the tree', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);

    $this->put('made-cms/news/'.$page->id, ['title' => 'Ander', 'slug' => 'ander'])->assertNotFound();

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->put('made-cms/news/'.$this->article->id, ['title' => 'Ander', 'slug' => 'ander'])
        ->assertForbidden();

    expect($page->refresh()->title)->toBe('Over ons')
        ->and($this->article->refresh()->title)->toBe('Open dag');
});

it('sends a guest to the login', function (): void {
    auth('made-cms')->logout();

    $this->put('made-cms/news/'.$this->article->id, ['title' => 'Ander', 'slug' => 'ander'])
        ->assertRedirect(route('made-cms-package.login'));
});

it('shows the card again with what was typed, not saved, after a refusal', function (): void {
    saveArticleBasics($this->article, ['title' => 'Andere titel', 'slug' => '---']);

    $card = str((string) $this->get('made-cms/news/'.$this->article->id)->getContent())
        ->after('<section class="kaart" aria-labelledby="made-cms-basis">')->before('</section>')->value();

    expect($card)
        ->toContain('value="Andere titel"')
        ->toContain('<p class="veld-fout" id="made-cms-slug-fout">Een adres bestaat uit kleine letters, cijfers en streepjes, zoals open-dag.</p>')
        ->toContain('data-unsaved-stand')
        ->not->toMatch('/data-unsaved-stand\s+hidden/');
});
