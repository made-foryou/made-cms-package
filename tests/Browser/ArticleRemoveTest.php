<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\FindRunningVersion;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    useWorkbenchSite();

    $this->overview = newsOverview();
    $this->article = Page::factory()->article($this->overview)->published()->datedAt(now()->subDay())->at('/nieuws/open-dag')
        ->withStrips([storedStrip('tekst', ['kop' => 'Open dag', 'tekst' => '<p>Kom langs op zondag.</p>'], id: 'tekst')])
        ->create(['title' => 'Open *dag*', 'slug' => 'open-dag']);

    $this->writer = Editor::factory()->withRoles(Role::ContentManager)->sawWhatsNew(FindRunningVersion::run())->create();
    $this->actingAs($this->writer, 'made-cms');
});

/** The element that has the focus, by its value or its text. */
function focusedInDialog(): string
{
    return '() => document.activeElement.value || document.activeElement.textContent.trim()';
}

it('duplicates an article into a draft and opens the copy', function (): void {
    $screen = visit('/made-cms/news/'.$this->article->id)->resize(1280, 900);

    $screen->click('.kop-acties button[type="submit"]')
        ->assertSee('Open dag (kopie) is gemaakt als kopie van Open dag.')
        ->assertSeeIn('#made-cms-titel', 'Open dag (kopie)')
        ->assertSeeIn('.kop-regel .status', 'Concept')
        ->assertNoJavaScriptErrors();

    $copy = Page::query()->where('slug', 'open-dag-kopie')->sole();

    $screen->assertPathIs('/made-cms/news/'.$copy->id);
});

it('asks where the visitors of a live article go, deletes it and sends its address on to the news', function (): void {
    $screen = visit('/made-cms/news/'.$this->article->id)->resize(1280, 900);

    $screen->click('section[aria-labelledby="made-cms-weghalen"] a[href*="delete=ask"]')
        ->assertSee('Open dag verwijderen · stap 1 van 2')
        ->assertSee('Nieuws, het overzicht van de berichten')
        ->assertNoJavaScriptErrors();

    expect($screen->script("() => document.querySelector('.weghaaldialoog').matches(':modal')"))->toBeTrue()
        ->and($screen->script(focusedInDialog()))->toBe((string) $this->overview->id);

    $screen->click('.weghaaldialoog button[type="submit"]')
        ->assertSee('Open dag verwijderen?')
        ->assertSee('/nieuws/open-dag stuurt permanent door naar /nieuws (301).');

    $screen->click('.weghaaldialoog button.gevaar')
        ->assertPathIs('/made-cms/news')
        ->assertSee('Open dag is verwijderd. Bezoekers van /nieuws/open-dag gaan nu naar Nieuws.')
        ->assertSeeIn('section[aria-labelledby="made-cms-verwijderd"]', 'Open dag')
        ->assertNoJavaScriptErrors();

    expect(Page::query()->find($this->article->id))->toBeNull();

    visit('/nieuws/open-dag')->assertPathIs('/nieuws');
});

it('restores a deleted article from the notice and from the block below the news', function (): void {
    $screen = visit('/made-cms/news/'.$this->article->id.'?delete=confirm&to=none#made-cms-weghalen-dialoog')->resize(1280, 900);

    $screen->click('.weghaaldialoog button.gevaar')
        ->assertPathIs('/made-cms/news')
        ->click('.bericht[role="status"] form button[type="submit"]')
        ->assertSee('Open dag is teruggezet.')
        ->assertDontSee('Verwijderde berichten');

    DeletePage::run($this->article->refresh());

    $screen = visit('/made-cms/news')->resize(1280, 900);

    $screen->click('section[aria-labelledby="made-cms-verwijderd"] button[type="submit"]')
        ->assertPathIs('/made-cms/news')
        ->assertSee('Open dag is teruggezet.')
        ->assertNoJavaScriptErrors();

    expect(Page::query()->find($this->article->id)?->route?->path)->toBe('/nieuws/open-dag');
});

it('shows why an article cannot come back where the editor restored it, below a long list', function (): void {
    foreach (range(1, 12) as $number) {
        Page::factory()->article($this->overview)->published()->datedAt(now()->subDays($number + 1))->at('/nieuws/bericht-'.$number)
            ->create(['title' => 'Bericht '.$number, 'slug' => 'bericht-'.$number]);
    }
    DeletePage::run($this->article);
    Page::factory()->article($this->overview)->at('/nieuws/open-dag')->create(['title' => 'Nieuwe open dag', 'slug' => 'open-dag']);
    $screen = visit('/made-cms/news')->resize(1280, 900);

    $screen->click('section[aria-labelledby="made-cms-verwijderd"] button[type="submit"]')
        ->assertPathIs('/made-cms/news')
        ->assertSee('Open dag kan nog niet terug: een andere pagina of een ander bericht heeft het adres /nieuws/open-dag inmiddels.')
        ->assertNoJavaScriptErrors();

    expect($screen->script('() => window.scrollY > 0'))->toBeTrue()
        ->and($screen->script("() => { const box = document.querySelector('section[aria-labelledby=\"made-cms-verwijderd\"] .bericht.fout').getBoundingClientRect(); return box.top >= 0 && box.bottom <= window.innerHeight; }"))->toBeTrue();
});

it('deletes a draft with one confirmation', function (): void {
    $draft = Page::factory()->article($this->overview)->at('/nieuws/concept')->create(['title' => 'Concept', 'slug' => 'concept']);
    $screen = visit('/made-cms/news/'.$draft->id)->resize(1280, 900);

    $screen->click('section[aria-labelledby="made-cms-weghalen"] a[href*="delete=confirm"]')
        ->assertSee('Concept verwijderen?')
        ->assertDontSee('stap 1 van 2')
        ->click('.weghaaldialoog button.gevaar')
        ->assertPathIs('/made-cms/news')
        ->assertSee('Concept is verwijderd. Het stond nog niet op de site, dus er verandert niets voor bezoekers.')
        ->assertNoJavaScriptErrors();
});

it('closes the dialog with Escape and keeps the article', function (): void {
    $screen = visit('/made-cms/news/'.$this->article->id.'?delete=ask#made-cms-weghalen-dialoog')->resize(1280, 900);

    $screen->assertSee('Waar moeten bezoekers heen?')
        ->keys('.weghaaldialoog', 'Escape')
        ->assertPathIs('/made-cms/news/'.$this->article->id)
        ->assertDontSee('Waar moeten bezoekers heen?')
        ->assertNoJavaScriptErrors();

    expect(Page::query()->find($this->article->id))->not->toBeNull();
});

it('fits the dialog on a phone, in the dark too', function (): void {
    $this->writer->forceFill(['theme' => 'dark'])->save();
    Page::factory()->published()->at('/teams/jeugd-en-recreanten')->create(['title' => 'Jeugd en recreanten', 'slug' => 'jeugd-en-recreanten']);
    Page::factory()->article($this->overview)->published()->at('/nieuws/clubkampioenschappen-van-het-afgelopen-seizoen')
        ->create(['title' => 'De clubkampioenschappen van het afgelopen seizoen']);
    $screen = visit('/made-cms/news/'.$this->article->id.'?delete=ask#made-cms-weghalen-dialoog')->resize(390, 844);

    expect($screen->script('() => document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue()
        ->and($screen->script("() => document.querySelector('.weghaaldialoog').getBoundingClientRect().right <= window.innerWidth"))->toBeTrue()
        ->and($screen->script("() => document.querySelector('.weghaaldialoog select').getBoundingClientRect().right <= document.querySelector('.weghaaldialoog').getBoundingClientRect().right"))->toBeTrue()
        ->and($screen->script("() => getComputedStyle(document.querySelector('.weghaaldialoog')).backgroundColor !== 'rgb(255, 255, 255)'"))->toBeTrue();

    $screen->assertNoJavaScriptErrors();
});
