<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Actions\FindRunningVersion;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    useWorkbenchSite();

    $this->overview = newsOverview();
    $this->strips = [storedStrip('tekst', ['kop' => 'Open dag', 'tekst' => '<p>Kom langs op zondag.</p>'], id: 'tekst')];
    $this->moment = now()->addDays(3)->setTime(9, 0)->toImmutable();

    // The bar of the edit shell is the bar without news: the editor saw the notes of the version that runs.
    $this->writer = Editor::factory()->withRoles(Role::ContentManager)->sawWhatsNew(FindRunningVersion::run())->create(['name' => 'Muriël de Graaf']);
    $this->actingAs($this->writer, 'made-cms');
});

/**
 * A CSS selector inside the card Publiceren of the screen of an article.
 */
function inPublishCard(string $selector): string
{
    return 'section[aria-labelledby="made-cms-publiceren"] '.$selector;
}

/**
 * A JavaScript expression for whether the field with the id shows, inside a details element that may be closed.
 */
function publishFieldShows(string $id): string
{
    return "() => document.getElementById('{$id}').checkVisibility()";
}

it('plans a draft from its card, changes the moment, takes the plan away and publishes it', function (): void {
    $article = Page::factory()->article($this->overview)->at('/nieuws/open-dag')->withDraft($this->strips)
        ->create(['title' => 'Open dag', 'slug' => 'open-dag', 'author_id' => $this->writer->id]);
    $later = $this->moment->addDay()->setTime(10, 30);

    $screen = visit('/made-cms/news/'.$article->id)->resize(1280, 900);

    $screen->assertSeeIn(inPublishCard('.publiceer-kop'), 'Nog niet gepubliceerd');

    expect($screen->script(publishFieldShows('made-cms-publish_at')))->toBeFalse();

    $screen->click(inPublishCard('details:has([name="publish_at"]) > summary'));

    expect($screen->script(publishFieldShows('made-cms-publish_at')))->toBeTrue();

    $screen->type('#made-cms-publish_at', $this->moment->format('Y-m-d\TH:i'))
        ->click(inPublishCard('details:has([name="publish_at"]) form:first-of-type button[type="submit"]'))
        ->assertSeeIn(inPublishCard('[role="status"]'), 'Het moment is opgeslagen.')
        ->assertSeeIn('.kop-regel .status', 'Ingepland');

    expect($screen->script('() => location.hash'))->toBe('#made-cms-publiceren')
        ->and($article->refresh()->publish_at?->equalTo($this->moment))->toBeTrue()
        ->and($screen->script(publishFieldShows('made-cms-publish_at')))->toBeFalse();

    $screen->click(inPublishCard('details:has([name="publish_at"]) > summary'))
        ->assertSeeIn(inPublishCard('details:has([name="publish_at"]) > summary'), 'Moment wijzigen')
        ->assertValue('#made-cms-publish_at', $this->moment->format('Y-m-d\TH:i'))
        ->type('#made-cms-publish_at', $later->format('Y-m-d\TH:i'))
        ->click(inPublishCard('details:has([name="publish_at"]) form:first-of-type button[type="submit"]'))
        ->assertSeeIn(inPublishCard('[role="status"]'), 'Het moment is opgeslagen.');

    expect($article->refresh()->publish_at?->equalTo($later))->toBeTrue();

    $screen->click(inPublishCard('details:has([name="publish_at"]) > summary'))
        ->click(inPublishCard('details:has([name="publish_at"]) form:last-of-type button[type="submit"]'))
        ->assertSeeIn(inPublishCard('[role="status"]'), 'De planning is weggehaald. Het concept staat nog klaar.')
        ->assertSeeIn('.kop-regel .status', 'Concept');

    expect($article->refresh()->publish_at)->toBeNull();

    $screen->click(inPublishCard('.publiceer-actie button[type="submit"]'))
        ->assertSeeIn(inPublishCard('[role="status"]'), 'Gepubliceerd: bezoekers zien het nu.')
        ->assertSeeIn('.kop-regel .status', 'Live')
        ->assertNoJavaScriptErrors();

    expect($article->refresh()->status)->toBe(PageStatus::Published)
        ->and($article->dated_at)->not->toBeNull();
});

it('takes a live article off the site after saying what stops working, and publishes it again under its old date', function (): void {
    $dated = CarbonImmutable::parse('2026-10-15 10:12');
    $article = Page::factory()->article($this->overview)->published()->datedAt($dated)->withStrips($this->strips)
        ->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag', 'author_id' => $this->writer->id]);
    Redirect::factory()->at('/open-dag')->toPage($article)->create();

    $screen = visit('/made-cms/news/'.$article->id)->resize(1280, 900);

    $screen->assertSeeIn(inPublishCard('.publiceer-kop'), 'Live sinds 15 oktober')
        ->assertDontSee('Ja, haal het van de site')
        ->click(inPublishCard('details:has(form[action$="/offline"]) > summary'))
        ->assertSeeIn(inPublishCard('details:has(form[action$="/offline"])'), '1 redirect stuurt ernaartoe; die werken niet tot het terugkomt.')
        ->click(inPublishCard('details:has(form[action$="/offline"]) button[type="submit"]'))
        ->assertSeeIn(inPublishCard('[role="status"]'), 'Van de site gehaald. Publiceer het weer wanneer je wilt.')
        ->assertSeeIn(inPublishCard('.publiceer-kop'), 'Van de site gehaald')
        ->assertSeeIn('.kop-regel .status', 'Concept')
        ->assertSee('Van de site gehaald: bezoekers zien het niet. Publiceer het weer als je wilt.');

    expect($article->refresh()->status)->toBe(PageStatus::Draft);

    $screen->click(inPublishCard('.publiceer-actie button[type="submit"]'))
        ->assertSeeIn(inPublishCard('[role="status"]'), 'Gepubliceerd: bezoekers zien het nu.')
        ->assertSeeIn('.kop-regel .status', 'Live')
        ->assertNoJavaScriptErrors();

    expect($article->refresh()->status)->toBe(PageStatus::Published)
        ->and($article->dated_at?->equalTo($dated))->toBeTrue();
});

it('changes the date of the article and keeps its time, and the field holds back a day after today', function (): void {
    $dated = now()->subDays(10)->setTime(10, 12)->toImmutable();
    $article = Page::factory()->article($this->overview)->published()->datedAt($dated)->withStrips($this->strips)
        ->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);

    $screen = visit('/made-cms/news/'.$article->id)->resize(1280, 900);

    $screen->click(inPublishCard('details:has([name="dated_on"]) > summary'))
        ->type('#made-cms-dated_on', now()->addDay()->format('Y-m-d'))
        ->click(inPublishCard('details:has([name="dated_on"]) button[type="submit"]'));

    expect($screen->script("() => document.getElementById('made-cms-dated_on').validity.rangeOverflow"))->toBeTrue()
        ->and($article->refresh()->dated_at?->equalTo($dated))->toBeTrue();

    $screen->type('#made-cms-dated_on', $dated->subDays(5)->format('Y-m-d'))
        ->click(inPublishCard('details:has([name="dated_on"]) button[type="submit"]'))
        ->assertSeeIn(inPublishCard('[role="status"]'), 'De datum is opgeslagen.')
        ->assertNoJavaScriptErrors();

    expect($article->refresh()->dated_at?->equalTo($dated->subDays(5)))->toBeTrue();
});

it('changes the moment of a planned article from the bar of the edit shell in its card', function (): void {
    $article = Page::factory()->article($this->overview)->at('/nieuws/open-dag')->withDraft($this->strips)->scheduledAt($this->moment)
        ->create(['title' => 'Open dag', 'slug' => 'open-dag']);

    $shell = visit('/made-cms/pages/'.$article->id.'/edit');

    expect($shell->script(waitUntil("document.querySelector('[data-slot=\"bar-stop\"]')?.getAttribute('aria-haspopup') === 'dialog'")))->toBeTrue();

    $shell->click('[data-slot="bar-scheduled-summary"]')
        ->click('[data-slot="bar-scheduled-change"]')
        ->assertPathIs('/made-cms/news/'.$article->id)
        ->assertNoJavaScriptErrors();

    expect($shell->script('() => location.hash'))->toBe('#made-cms-publiceren')
        ->and($shell->script("() => document.querySelector('section.publiceren').dataset.stand"))->toBe('planned');
});

it('fits a phone with its forms open, in the dark too', function (): void {
    $this->writer->forceFill(['theme' => 'dark'])->save();
    $article = Page::factory()->article($this->overview)->published()->datedAt(now()->subDays(10))->withStrips($this->strips)
        ->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);

    $screen = visit('/made-cms/news/'.$article->id)->resize(390, 844);

    $screen->click(inPublishCard('details:has(form[action$="/offline"]) > summary'))
        ->click(inPublishCard('details:has([name="dated_on"]) > summary'));

    expect($screen->script('() => document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue()
        ->and($screen->script("() => { const card = document.querySelector('section[aria-labelledby=\"made-cms-publiceren\"]').getBoundingClientRect(); return [...document.querySelectorAll('section[aria-labelledby=\"made-cms-publiceren\"] .openklap-formulier, section[aria-labelledby=\"made-cms-publiceren\"] .knop')].every((part) => { const box = part.getBoundingClientRect(); return box.left >= card.left && box.right <= card.right; }); }"))->toBeTrue()
        ->and($screen->script("() => getComputedStyle(document.querySelector('section[aria-labelledby=\"made-cms-publiceren\"]')).backgroundColor !== 'rgb(255, 255, 255)'"))->toBeTrue();

    $screen->assertNoJavaScriptErrors();
});
