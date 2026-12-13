<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\SyncMediaUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    Storage::fake('public');
    useStripTypes();
});

function altScreen(string $query = '', Role $role = Role::SeoSpecialist): string
{
    return (string) test()->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')
        ->get('made-cms/alt-texts'.$query)
        ->assertOk()
        ->getContent();
}

/**
 * The site of the design, smaller: a team photo on Onze teams and Locatie, a photo of a camera on Locatie, one with
 * only its file name, one described and one in Media that is on no page.
 *
 * @return array{teamfoto: Media, camera: Media, named: Media, described: Media, orphan: Media, teams: Page, locatie: Page}
 */
function altScreenSite(): array
{
    $teamfoto = Media::factory()->create(['name' => 'teamfoto-merwestad-1', 'width' => 1600, 'height' => 1067, 'size' => 412_000]);
    $camera = Media::factory()->create(['name' => 'img-4821']);
    $named = Media::factory()->withAlt('IMG_5000.jpg')->create(['name' => 'img-5000']);
    $described = Media::factory()->withAlt('Spelers aan vier tafels')->create(['name' => 'training-dinsdag']);
    $orphan = Media::factory()->in(MediaFolder::factory()->create(['name' => 'Nieuws']))->create(['name' => 'clubkampioenschappen-2026-3']);

    $teams = Page::factory()->published()->atPosition(1)->withStrips([
        storedStrip('hero', ['kop' => 'Merwestad 1', 'intro' => 'Merwestad 1 speelt dit seizoen in de 2e klasse.', 'foto' => $teamfoto->id]),
    ])->create(['title' => 'Onze teams']);
    $locatie = Page::factory()->published()->atPosition(2)->withStrips([
        storedStrip('hero', ['kop' => 'Parkeren', 'intro' => 'Parkeren kan gratis naast de hal.', 'foto' => $camera->id]),
        storedStrip('hero', ['kop' => 'Zaal', 'foto' => $teamfoto->id]),
        storedStrip('hero', ['kop' => 'Training', 'foto' => $named->id]),
        storedStrip('hero', ['kop' => 'Dinsdag', 'foto' => $described->id]),
    ])->create(['title' => 'Locatie']);
    SyncMediaUsage::run($teams);
    SyncMediaUsage::run($locatie);

    return compact('teamfoto', 'camera', 'named', 'described', 'orphan', 'teams', 'locatie');
}

it('opens Alt-teksten at its own address', function (): void {
    expect(route('made-cms-package.screens.alt-texts', [], false))->toBe('/made-cms/alt-texts');
});

it('opens for whoever opens the alt texts, and for no one else', function (Role $role, bool $opens): void {
    $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms')
        ->get('made-cms/alt-texts')
        ->assertStatus($opens ? 200 : 403);
})->with([
    'the admin' => [Role::Admin, true],
    'the seo specialist' => [Role::SeoSpecialist, true],
    'the content manager' => [Role::ContentManager, false],
    'the webmaster' => [Role::Webmaster, false],
    'the owner' => [Role::Owner, false],
]);

it('sends a guest to the login page', function (): void {
    $this->get('made-cms/alt-texts')->assertRedirect(route('made-cms-package.login'));
});

it('is never stored by a cache, framed or indexed', function (): void {
    $response = $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->get('made-cms/alt-texts')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    expect($response->headers->getCacheControlDirective('no-store'))->toBeTrue();
});

it('says what an alt text is for and how many images need one, with the rounds of work', function (): void {
    altScreenSite();

    expect(altScreen())
        ->toContain('<span class="eyebrow">Vindbaarheid</span>')
        ->toContain('<h1 id="made-cms-titel">Alt-teksten</h1>')
        ->toContain('<p class="intro">Een alt-tekst zegt wat er op een afbeelding staat voor wie hem niet ziet: bezoekers met een schermlezer, en Google. 3 afbeeldingen hebben er nog geen. Eén afbeelding heeft alleen zijn bestandsnaam. Je loopt ze hier één voor één af; wat je invult geldt overal waar de afbeelding staat.</p>')
        ->toContain('value="missing" aria-pressed="true" data-filter="missing"><span class="filter-bol let" aria-hidden="true"></span>3 zonder alt-tekst</button>')
        ->toContain('value="file_name" aria-pressed="false" data-filter="file_name"><span class="filter-bol let" aria-hidden="true"></span>1 met alleen de bestandsnaam</button>')
        ->toContain('data-filter="all">Alle 5 afbeeldingen</button>')
        ->not->toContain('data-filter="described"')
        ->toContain('<span class="metavoortgang-tekst">0 van 3 gedaan</span>');
});

it('opens the image on the most pages first, with where it is, the text around it and a proposal from its name', function (): void {
    ['teamfoto' => $teamfoto, 'camera' => $camera, 'orphan' => $orphan] = altScreenSite();

    expect(altScreen())
        ->toContain('<span class="eyebrow">Afbeelding 1 van 3</span>')
        ->toContain('<h2 id="made-cms-alt-kop">Wat staat hierop?</h2>')
        ->toContain('<span class="altbestand-naam" id="made-cms-alt-naam">teamfoto-merwestad-1.webp</span> <span class="altbestand-meta">· 1600 × 1067 · 412 kB</span>')
        ->toContain('<li><strong>Locatie</strong> — Hero › Foto</li>')
        ->toContain('<li><strong>Onze teams</strong> — Hero › Foto</li>')
        ->toContain('<p class="altomheen">“Merwestad 1 speelt dit seizoen in de 2e klasse.”</p>')
        ->toContain('<span class="metavoorstel-kop">Voorstel uit de bestandsnaam</span>')
        ->toContain('<p class="metavoorstel-tekst" data-alt-suggestion>Teamfoto merwestad 1.</p>')
        ->toContain('<span class="metavoorstel-lengte">21 tekens — mager; zeg liever wie er staat en wat er gebeurt.</span>')
        ->toContain('<p class="metapaneel-noot">Geldt op beide pagina’s waar hij staat.</p>')
        ->toContain('action="/made-cms/alt-texts/'.$teamfoto->id.'"')
        ->toContain('<input type="hidden" name="filter" value="missing">')
        ->toContain('<button type="submit" class="knop">Opslaan en volgende</button>')
        ->toContain('<a class="tekstlink" href="/made-cms/alt-texts?filter=missing&amp;file='.$camera->id.'#made-cms-afwerken">Overslaan</a>')
        ->toContain('<span class="sectienoot">Nog 2, op de meeste pagina’s eerst; afbeeldingen die nergens staan als laatste</span>')
        ->toContain('href="/made-cms/alt-texts?filter=missing&amp;file='.$orphan->id.'#made-cms-afwerken"');
});

it('proposes nothing for a name of a camera, and says where the only place is', function (): void {
    ['camera' => $camera] = altScreenSite();

    expect(altScreen('?filter=missing&file='.$camera->id))
        ->toContain('<span class="eyebrow">Afbeelding 2 van 3</span>')
        ->toContain('<p class="altgeenvoorstel">Geen voorstel: de bestandsnaam (img-4821) zegt niets over wat erop staat. Kijk naar de foto en de tekst eromheen, en schrijf op wat je iemand aan de telefoon zou vertellen.</p>')
        ->not->toContain('data-alt-suggestion')
        ->toContain('<p class="metapaneel-noot">Geldt op Locatie, de enige plek waar hij staat.</p>');
});

it('says where an image on no page is, and links to Media only for who opens it', function (): void {
    ['orphan' => $orphan] = altScreenSite();

    $seo = altScreen('?file='.$orphan->id);
    $admin = altScreen('?file='.$orphan->id, Role::Admin);

    expect($seo)->toContain('<p><strong>Geen enkele pagina.</strong> Hij staat in Media, in de map Nieuws, maar wordt nergens gebruikt.</p>')
        ->toContain('<p class="metavoorstel-tekst" data-alt-suggestion>Clubkampioenschappen 2026.</p>')
        ->toContain('<p class="metapaneel-noot">Geldt zodra hij ergens op de site staat.</p>')
        ->not->toContain('Bekijk in Media')
        ->not->toContain('Tekst eromheen')
        ->and($admin)->toContain('<a class="tekstlink" href="/made-cms/media?file='.$orphan->id.'">Bekijk in Media</a>');
});

it('names an article it is on after its collection, without the stars of its title', function (): void {
    useCollections();
    $photo = Media::factory()->create(['name' => 'open-dag-zaal']);
    $article = Page::factory()->article(newsOverview())->published()->withStrips([
        storedStrip('hero', ['kop' => 'Welkom', 'foto' => $photo->id]),
    ])->create(['title' => 'De *open* dag']);
    SyncMediaUsage::run($article);

    $html = altScreen('?file='.$photo->id);

    expect($html)->toContain('<li><strong>Nieuws › De open dag</strong> — Hero › Foto</li>')
        ->toContain('<p class="metapaneel-noot">Geldt op Nieuws › De open dag, de enige plek waar hij staat.</p>')
        ->not->toContain('Geen enkele pagina.')
        ->not->toContain('De *open* dag');
});

it('opens the round of the images with only their file name', function (): void {
    ['named' => $named] = altScreenSite();

    expect(altScreen('?filter=file_name'))
        ->toContain('<span class="eyebrow">Afbeelding 1 van 1</span>')
        ->toContain('IMG_5000.jpg</textarea>')
        ->toContain('action="/made-cms/alt-texts/'.$named->id.'"')
        ->not->toContain('>Overslaan</a>');
});

it('shows that all is in order, with the last images described to look over', function (): void {
    ['teamfoto' => $teamfoto, 'camera' => $camera, 'named' => $named, 'orphan' => $orphan, 'described' => $described] = altScreenSite();
    $teamfoto->update(['alt' => 'Het eerste team', 'described_at' => now()->subMinute()]);
    $camera->update(['decorative' => true, 'described_at' => now()]);
    $named->update(['alt' => 'Spelers tijdens de training']);
    $orphan->update(['alt' => 'De beker']);

    $seo = altScreen();

    expect($seo)
        ->toContain('Alle 5 afbeeldingen hebben er een, of zijn bewust gemarkeerd als decoratief. Er is niets te doen.')
        ->toContain('data-filter="described"><span class="filter-bol goed" aria-hidden="true"></span>4 met alt-tekst</button>')
        ->toContain('data-filter="decorative">1 decoratief</button>')
        ->toContain('<h2 id="made-cms-alt-klaar">Elke afbeelding is beschreven, of bewust overgeslagen.</h2>')
        ->toContain('4 afbeeldingen hebben een alt-tekst, 1 is decoratief.')
        ->not->toContain('Naar Media')
        ->toContain('<span class="sectienoot">De laatste 5, met hun alt-tekst</span>')
        ->toContain('<span class="altnakijk-alt">Decoratief — schermlezers slaan hem over</span>')
        ->toContain('href="/made-cms/alt-texts?filter=decorative&amp;file='.$camera->id.'#made-cms-afwerken" aria-label="img-4821 aanpassen">Aanpassen</a>')
        ->toContain('href="/made-cms/alt-texts?filter=described&amp;file='.$described->id.'#made-cms-afwerken"')
        ->and(altScreen('?filter=decorative'))->toContain('<span class="eyebrow">Afbeelding 1 van 1</span>')->not->toContain('gedaan</span>')
        ->and(strpos($seo, 'img-4821 aanpassen'))->toBeLessThan(strpos($seo, 'teamfoto-merwestad-1 aanpassen'))
        ->and(altScreen('', Role::Admin))->toContain('<a class="knop stil" href="/made-cms/media">Naar Media</a>');
});

it('says there are no images yet', function (): void {
    expect(altScreen())->toContain('Er staan nog geen afbeeldingen in Media.')
        ->not->toContain('data-filter=');
});

it('never refuses its address', function (string $query): void {
    altScreenSite();

    altScreen($query);
})->with([
    'an unknown filter' => ['?filter=nope'],
    'a file that is gone' => ['?file=999999'],
    'no number' => ['?file=abc&done=-3'],
    'a list' => ['?filter[]=missing&file[]=1'],
    'far too many done' => ['?done=99999999999'],
]);

it('reads the screen with a fixed number of queries', function (): void {
    noteRunningVersion();

    $count = function (): int {
        $editor = Editor::factory()->withRoles(Role::SeoSpecialist)->create();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($editor, 'made-cms')->get('made-cms/alt-texts')->assertOk();

        return count(DB::getQueryLog());
    };

    altScreenSite();
    $few = $count();

    foreach (range(1, 4) as $index) {
        $page = Page::factory()->published()->atPosition(10 + $index)->withStrips([storedStrip('hero', ['foto' => Media::factory()->create()->id])])->create();
        SyncMediaUsage::run($page);
    }

    expect($count())->toBe($few);
});
