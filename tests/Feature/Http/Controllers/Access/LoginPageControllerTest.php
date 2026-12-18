<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Access\Notifications\LoginCodeNotification;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
});

it('serves the login page on the cms prefix itself', function (): void {
    expect(route('made-cms-package.login', [], false))->toBe('/made-cms');

    $this->get('made-cms')
        ->assertOk()
        ->assertSee('<title>Inloggen bij TTV Merwestad</title>', false)
        ->assertSee('data-view="login"', false)
        ->assertSee('data-start="email"', false)
        ->assertSee('<template data-step="email">', false)
        ->assertSee('<template data-step="continue">', false)
        ->assertSee('"session":"\/made-cms\/session"', false)
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('is never stored by a cache', function (): void {
    expect($this->get('made-cms')->headers->getCacheControlDirective('no-store'))->toBeTrue();
});

it('opens for every visitor, also without the launcher tile', function (): void {
    config(['made-cms-package.launcher.enabled' => false, 'made-cms-package.launcher.allowed_ips' => []]);

    $response = $this->get('made-cms')->assertOk()->assertSee('data-start="email"', false);

    // The page is the launcher's own markup; no tile is injected on top of it.
    expect(substr_count((string) $response->getContent(), '<made-cms-launcher'))->toBe(1);
});

it('uses the page texts of the design', function (): void {
    $this->get('made-cms')
        ->assertSee('Welkom terug.')
        ->assertSee('We halen op waar je gebleven was.')
        ->assertSee('Elke site heeft zijn eigen deur.')
        ->assertDontSee('De site wordt bewerkbaar.');
});

it('links to help with logging in when the host has a help page', function (): void {
    $this->get('made-cms')->assertDontSee('Hulp bij inloggen');

    config(['made-cms-package.mail.help_url' => 'https://made-foryou.nl/hulp']);

    $this->get('made-cms')
        ->assertSee('Hulp bij inloggen')
        ->assertSee('href="https://made-foryou.nl/hulp"', false);
});

it('takes a logged-in editor straight on to where they were', function (): void {
    $this->actingAs(Editor::factory()->create(['name' => 'Menno Tempelaar']), 'made-cms')
        ->get('made-cms')
        ->assertOk()
        ->assertSee('data-start="continue"', false)
        ->assertSee('"editor":{"first_name":"Menno","initial":"M","name":"Menno Tempelaar",', false);
});

it('links from where the editor was to the start page of the cms', function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms')
        ->assertSee('"start":"\\/made-cms\\/start"', false)
        ->assertSee('<a class="tekstlink" href="/made-cms/start">Naar de startpagina</a>', false);
});

it('comes back to the page after the link in the mail and shows the editor is in', function (): void {
    Sleep::fake();
    Notification::fake();
    Editor::factory()->create(['email' => 'menno@made-foryou.nl']);

    $this->postJson('made-cms/login/email', ['email' => 'menno@made-foryou.nl'])->assertOk();
    $this->postJson('made-cms/login/code', ['return_to' => '/made-cms'])->assertOk();

    $link = '';

    Notification::assertSentOnDemand(LoginCodeNotification::class, function (LoginCodeNotification $notification) use (&$link): bool {
        $link = (string) parse_url($notification->url, PHP_URL_PATH);

        return true;
    });

    $this->post($link)->assertRedirect('/made-cms');

    $this->get('made-cms')->assertSee('data-start="done"', false);
    $this->get('made-cms')->assertSee('data-start="continue"', false);
});

/**
 * A page of the tree that an editor changed a number of minutes before noon on 18 December, the frozen now.
 *
 * @param  array<string, mixed>  $attributes
 */
function pageWorkedOnBy(Editor $editor, string $title, int $minutesAgo, array $attributes = []): Page
{
    return Page::factory()->create([
        'title' => $title,
        'updated_by' => $editor->id,
        'updated_at' => CarbonImmutable::parse('2026-12-18 12:00:00')->subMinutes($minutesAgo),
        ...$attributes,
    ]);
}

it('puts no titles of pages in the page of a guest, and loads the page again once they are in', function (): void {
    pageWorkedOnBy(Editor::factory()->create(), 'Geheim concept', 5);

    $this->get('made-cms')
        ->assertOk()
        ->assertDontSee('Geheim concept')
        ->assertSee('"continue":"\\/made-cms"', false);
});

it('offers the editor what they changed last, each opening the edit shell', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-18 12:00:00'));
    useCollections();
    $editor = Editor::factory()->create();
    $article = Page::factory()->article(newsOverview())->scheduledAt(CarbonImmutable::parse('2026-12-20 09:00:00'))->create([
        'title' => 'De *open* dag',
        'updated_by' => $editor->id,
        'updated_at' => CarbonImmutable::parse('2026-12-18 11:55:00'),
    ]);
    $page = pageWorkedOnBy($editor, 'Over ons', 30, ['status' => PageStatus::Published, 'hidden' => true]);
    $draft = pageWorkedOnBy($editor, 'Contact', 60 * 26);

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms')
        ->assertSee('"continue":null', false)
        ->assertSee('Verder waar je was?')
        ->assertSee('Dit had je als laatste open op TTV Merwestad.')
        ->assertSeeInOrder([
            '<a class="keuze actief" href="/made-cms/pages/'.$article->id.'/edit">',
            '<span class="keuze-titel">De open dag</span><span class="keuze-uitleg">Bericht · vandaag 11:55</span>',
            '<span class="pil planned">Ingepland</span>',
            '<a class="keuze" href="/made-cms/pages/'.$page->id.'/edit">',
            '<span class="keuze-titel">Over ons</span><span class="keuze-uitleg">Pagina · vandaag 11:30</span>',
            '<span class="pil hidden">Verborgen</span>',
            '<a class="keuze" href="/made-cms/pages/'.$draft->id.'/edit">',
            '<span class="keuze-titel">Contact</span><span class="keuze-uitleg">Pagina · gisteren 10:00</span>',
            '<span class="pil draft">Concept</span>',
            '<a class="knop" href="/made-cms/pages/'.$article->id.'/edit"><span>Verder met De open dag</span></a>',
        ], false);
});

it('offers only the kinds of work the editor opens', function (): void {
    useCollections();
    $editor = Editor::factory()->withRoles(Role::SeoSpecialist)->create();
    Page::factory()->article(newsOverview())->create(['title' => 'De open dag', 'updated_by' => $editor->id]);
    pageWorkedOnBy($editor, 'Over ons', 5);

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms')
        ->assertSee('<span class="keuze-titel">Over ons</span>', false)
        ->assertDontSee('De open dag');
});

it('says where the editor can go when they changed nothing yet', function (): void {
    pageWorkedOnBy(Editor::factory()->create(), 'Van een ander', 5);

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms')
        ->assertSee('Waar wil je heen?')
        ->assertSee('Je hebt op TTV Merwestad nog niets gewijzigd.')
        ->assertDontSee('Verder waar je was?')
        ->assertDontSee('Van een ander')
        ->assertSee('<a class="knop" href="/"><span>Naar de site</span></a>', false)
        ->assertDontSee('knop secundair');
});

it('offers the work in English when the launcher speaks it', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);
    $editor = Editor::factory()->create();
    pageWorkedOnBy($editor, 'Over ons', 5);

    $this->actingAs($editor, 'made-cms')
        ->get('made-cms')
        ->assertSee('Pick up where you left off?')
        ->assertSee('<span class="pil draft">Draft</span>', false)
        ->assertSee('Continue with Over ons');

    $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->get('made-cms')
        ->assertSee('Where do you want to go?')
        ->assertSee('You have not changed anything on TTV Merwestad yet.');
});
