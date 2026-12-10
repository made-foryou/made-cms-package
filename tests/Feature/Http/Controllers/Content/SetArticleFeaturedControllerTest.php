<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    $this->travelTo(CarbonImmutable::parse('2026-10-22 12:00:00'));
    useCollections();
    $this->writer = Editor::factory()->withRoles(Role::ContentManager)->create();
    $this->actingAs($this->writer, 'made-cms');
    $this->overview = newsOverview();
    $this->article = Page::factory()->article($this->overview)->published()->datedAt(CarbonImmutable::parse('2026-10-15 09:00'))
        ->at('/nieuws/open-dag')->withMeta(null, 'Een omschrijving voor Google.')->create(['title' => '*Open* dag', 'slug' => 'open-dag']);
});

/**
 * The notice of the news screen, from its opening tag to its end.
 */
function featuredNotice(string $html): string
{
    return str($html)->after('id="made-cms-melding"')->before('</div>')->value();
}

it('features an article from the list, back at the notice with the search as it was', function (): void {
    $this->post('made-cms/news/'.$this->article->id.'/featured', ['featured' => '1', 'screen' => ['status' => ['live', 'hidden'], 'shown' => '100']])
        ->assertRedirect('/made-cms/news?status%5B%5D=live&shown=100#made-cms-melding')
        ->assertSessionHasNoErrors();

    $stored = Page::query()->findOrFail($this->article->id);
    $notice = featuredNotice((string) $this->get('made-cms/news?status[]=live&shown=100')->getContent());

    expect($stored->featured)->toBeTrue()
        ->and($stored->updated_by)->toBe($this->writer->id)
        ->and($notice)->toContain('<p><strong>‘Open dag’ is uitgelicht.</strong> Het staat nu bovenaan op /nieuws.</p>')
        ->toContain('<form method="post" action="/made-cms/news/'.$this->article->id.'/featured">')
        ->toContain('<input type="hidden" name="featured" value="0">')
        ->toContain('<input type="hidden" name="undo" value="1">')
        ->toContain('<input type="hidden" name="screen[status][]" value="live">')
        ->toContain('<input type="hidden" name="screen[shown]" value="100">')
        ->toContain('<button type="submit" class="actie klein">Ongedaan maken</button>')
        ->and((string) $this->get('made-cms/news')->getContent())->not->toContain('id="made-cms-melding"');
});

it('says of an article not on the site yet that it comes at the top once it appears', function (): void {
    $draft = Page::factory()->article($this->overview)->at('/nieuws/jeugd')->create(['title' => 'Jeugdtraining', 'slug' => 'jeugd']);

    $this->post('made-cms/news/'.$draft->id.'/featured', ['featured' => '1'])->assertRedirect('/made-cms/news#made-cms-melding');

    expect(featuredNotice((string) $this->get('made-cms/news')->getContent()))
        ->toContain('<p><strong>‘Jeugdtraining’ is uitgelicht.</strong> Het komt bovenaan op /nieuws zodra het verschijnt.</p>');
});

it('takes featuring off, and says the article stands on its date again', function (): void {
    $this->article->forceFill(['featured' => true])->save();
    $draft = Page::factory()->article($this->overview)->featured()->at('/nieuws/jeugd')->create(['title' => 'Jeugdtraining', 'slug' => 'jeugd']);

    $this->post('made-cms/news/'.$this->article->id.'/featured', ['featured' => '0'])->assertRedirect('/made-cms/news#made-cms-melding');
    $live = featuredNotice((string) $this->get('made-cms/news')->getContent());
    $this->post('made-cms/news/'.$draft->id.'/featured', ['featured' => '0']);
    $coming = featuredNotice((string) $this->get('made-cms/news')->getContent());

    expect(Page::query()->findOrFail($this->article->id)->featured)->toBeFalse()
        ->and($live)->toContain('<p><strong>‘Open dag’ is niet meer uitgelicht.</strong> Het staat weer op zijn datum tussen de andere berichten.</p>')
        ->toContain('<input type="hidden" name="featured" value="1">')
        ->and($coming)->toContain('<p><strong>‘Jeugdtraining’ is niet meer uitgelicht.</strong> Het verschijnt straks op zijn datum tussen de andere berichten.</p>');
});

it('undoes without a notice, back at the row of the article in the list as it was', function (): void {
    $this->article->forceFill(['featured' => true])->save();

    $this->post('made-cms/news/'.$this->article->id.'/featured', ['featured' => '0', 'undo' => '1', 'screen' => ['q' => 'open']])
        ->assertRedirect('/made-cms/news?q=open#made-cms-bericht-'.$this->article->id);

    expect(Page::query()->findOrFail($this->article->id)->featured)->toBeFalse()
        ->and((string) $this->get('made-cms/news?q=open')->getContent())->not->toContain('id="made-cms-melding"');
});

it('refuses a choice that is none, at the place of the notice', function (): void {
    $this->post('made-cms/news/'.$this->article->id.'/featured', ['featured' => 'ja', 'screen' => ['q' => 'open']])
        ->assertRedirect('/made-cms/news?q=open#made-cms-melding')
        ->assertSessionHasErrors(['featured' => 'Kies of het bericht uitgelicht wordt.']);

    expect((string) $this->get('made-cms/news?q=open')->getContent())
        ->toContain('<p class="bericht fout" role="alert" id="made-cms-melding">Kies of het bericht uitgelicht wordt.</p>')
        ->and(Page::query()->findOrFail($this->article->id)->featured)->toBeFalse();
});

it('refuses an editor who does not open the news and answers 404 for a page of the tree', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create();

    $this->post('made-cms/news/'.$page->id.'/featured', ['featured' => '1'])->assertNotFound();

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->post('made-cms/news/'.$this->article->id.'/featured', ['featured' => '1'])
        ->assertForbidden();

    expect(Page::query()->findOrFail($this->article->id)->featured)->toBeFalse()
        ->and(Page::query()->findOrFail($page->id)->featured)->toBeFalse();
});

it('features an article from its screen, back at the card Publiceren that says so', function (): void {
    $id = $this->article->id;

    $this->post('made-cms/news/'.$id.'/featured', ['featured' => '1', 'back' => 'article'])
        ->assertRedirect('/made-cms/news/'.$id.'#made-cms-publiceren');

    $html = $this->get('made-cms/news/'.$id)->assertOk()->getContent();

    expect($this->article->refresh()->featured)->toBeTrue()
        ->and($html)->toContain('<span class="melding-tekst">Het bericht is uitgelicht.</span>');

    $this->post('made-cms/news/'.$id.'/featured', ['featured' => '0', 'back' => 'article']);

    expect($this->get('made-cms/news/'.$id)->getContent())->toContain('<span class="melding-tekst">Het bericht is niet meer uitgelicht.</span>')
        ->and($this->get('made-cms/news')->getContent())->not->toContain('id="made-cms-melding"');
});

it('sends a refusal from the screen of the article back to its card', function (): void {
    $id = $this->article->id;

    $this->from('/made-cms/news/'.$id)
        ->post('made-cms/news/'.$id.'/featured', ['featured' => 'ja', 'back' => 'article'])
        ->assertRedirect('/made-cms/news/'.$id.'#made-cms-publiceren');

    expect($this->get('made-cms/news/'.$id)->getContent())->toContain('<p class="veld-fout" role="alert">Kies of het bericht uitgelicht wordt.</p>');
});
