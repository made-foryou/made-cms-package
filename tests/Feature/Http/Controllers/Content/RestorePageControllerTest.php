<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\MovePage;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

it('restores the page and its address', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    DeletePage::run($page);

    $this->post('made-cms/pages/'.$page->id.'/restore')->assertRedirect('/made-cms/pages');

    expect(Page::query()->with('route')->find($page->id)?->route?->path)->toBe('/over-ons');

    $this->get('made-cms/pages')
        ->assertSee('Over ons is teruggezet.')
        ->assertDontSee('id="made-cms-verwijderd"', false);
});

it('says that the links that went to the destination when it was removed stay there', function (): void {
    $home = Page::factory()->published()->at('/')->create(['title' => 'Home', 'slug' => 'home']);
    $page = Page::factory()->published()->at('/locatie')->create(['title' => 'Locatie', 'slug' => 'locatie']);
    DeletePage::run($page, $home->id);

    $this->post('made-cms/pages/'.$page->id.'/restore');

    $this->get('made-cms/pages')->assertSee('Locatie is teruggezet. Links die bij het weghalen naar Home gingen, wijzen daar nog.');
});

it('refuses a page whose parent is deleted, back at the deleted pages, and names it', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create(['title' => 'Team', 'slug' => 'team']);
    DeletePage::run($team);
    DeletePage::run($about);

    $this->from('/made-cms/pages')
        ->post('made-cms/pages/'.$team->id.'/restore')
        ->assertRedirect('/made-cms/pages#made-cms-verwijderd')
        ->assertSessionHasErrors(['restore' => 'Team kan nog niet terug: de pagina waar deze onder lag, is ook verwijderd. Zet die eerst terug.']);
});

it('refuses a page whose address another page took, and names both the page and the address', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    DeletePage::run($page);
    Page::factory()->at('/over-ons')->create(['title' => 'Over de club', 'slug' => 'over-ons']);

    $this->from('/made-cms/pages?q=over')
        ->post('made-cms/pages/'.$page->id.'/restore')
        ->assertRedirect('/made-cms/pages?q=over#made-cms-verwijderd')
        ->assertSessionHasErrors(['restore' => 'Over ons kan nog niet terug: een andere pagina heeft het adres /over-ons inmiddels. Geef die eerst een ander adres.']);
});

it('says a page is restored already', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);

    $this->from('/made-cms/pages')
        ->post('made-cms/pages/'.$page->id.'/restore')
        ->assertRedirect('/made-cms/pages#made-cms-verwijderd')
        ->assertSessionHasErrors(['restore' => 'Over ons is al teruggezet.']);
});

it('answers 404 for a page that does not exist', function (): void {
    $this->post('made-cms/pages/'.missingId().'/restore')->assertNotFound();
});

it('refuses a page whose address got longer than 255 characters and says why', function (): void {
    $above = Page::factory()->atPosition(0)->at('/'.str_repeat('b', 120))->create(['slug' => str_repeat('b', 120)]);
    $parent = Page::factory()->atPosition(1)->at('/'.str_repeat('a', 120))->create(['slug' => str_repeat('a', 120)]);
    $page = Page::factory()->under($parent)->at('/'.str_repeat('a', 120).'/'.str_repeat('d', 13))->create(['title' => 'Diep', 'slug' => str_repeat('d', 13)]);
    DeletePage::run($page);
    MovePage::run($parent, $above->id);

    $this->from('/made-cms/pages')
        ->post('made-cms/pages/'.$page->id.'/restore')
        ->assertRedirect('/made-cms/pages#made-cms-verwijderd')
        ->assertSessionHasErrors(['restore' => 'Diep kan nog niet terug: op zijn oude plek wordt het adres langer dan 255 tekens. Geef de pagina erboven eerst een korter adres.']);
});

it('notes the editor who restores the page', function (): void {
    $editor = Editor::factory()->create();
    $this->actingAs($editor, 'made-cms');
    $page = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);
    DeletePage::run($page);

    $this->post('made-cms/pages/'.$page->id.'/restore');

    expect(Page::query()->findOrFail($page->id)->updated_by)->toBe($editor->id);
});

it('refuses the overview page of a collection once another page lists its articles, and says why', function (): void {
    useCollections();
    $overview = newsOverview();
    DeletePage::run($overview);
    newsOverview('/blog');

    $this->from('/made-cms/pages')
        ->post('made-cms/pages/'.$overview->id.'/restore')
        ->assertRedirect('/made-cms/pages#made-cms-verwijderd')
        ->assertSessionHasErrors(['restore' => 'Nieuws kan nog niet terug: een andere pagina heeft de soort van deze pagina inmiddels. Geef die eerst een andere soort.']);
});

it('restores an article under the overview page and goes to the news screen', function (): void {
    useCollections();
    $article = Page::factory()->article(newsOverview())->published()->at('/nieuws/open-dag')->create(['title' => 'Open *dag*', 'slug' => 'open-dag']);
    DeletePage::run($article);

    $this->post('made-cms/pages/'.$article->id.'/restore')->assertRedirect('/made-cms/news');

    expect(Page::query()->with('route')->find($article->id)?->route?->path)->toBe('/nieuws/open-dag');

    $this->get('made-cms/news')->assertSee('Open dag is teruggezet.');
});

it('refuses an article once there is no overview page, in the words of an article', function (): void {
    useCollections();
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create(['title' => 'Open *dag*', 'slug' => 'open-dag']);
    DeletePage::run($article);
    Page::query()->whereKey($overview->id)->toBase()->update(['type' => null]);

    $this->from('/made-cms/news')
        ->post('made-cms/pages/'.$article->id.'/restore')
        ->assertRedirect('/made-cms/news#made-cms-verwijderd')
        ->assertSessionHasErrors(['restore' => 'Open dag kan nog niet terug: er is geen pagina voor je nieuws meer. Maak die pagina eerst.']);

    expect(Page::query()->find($article->id))->toBeNull();
});

it('refuses an article whose address another page or article took, back at the deleted articles, and names both', function (): void {
    useCollections();
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create(['title' => 'Open *dag*', 'slug' => 'open-dag']);
    DeletePage::run($article);
    Page::factory()->article($overview)->at('/nieuws/open-dag')->create(['title' => 'Nieuwe open dag', 'slug' => 'open-dag']);

    $this->from('/made-cms/news')
        ->post('made-cms/pages/'.$article->id.'/restore')
        ->assertRedirect('/made-cms/news#made-cms-verwijderd')
        ->assertSessionHasErrors(['restore' => 'Open dag kan nog niet terug: een andere pagina of een ander bericht heeft het adres /nieuws/open-dag inmiddels. Geef die eerst een ander adres.']);

    $this->get('made-cms/news')->assertSee('Open dag kan nog niet terug');
});
