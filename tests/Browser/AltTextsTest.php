<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\SyncMediaUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    Storage::fake('public');

    // The fake media disk has no address of its own: this serves its files, before the site takes every address.
    Route::get('storage/{path}', fn (string $path) => Storage::disk('public')->exists($path)
        ? response()->file(Storage::disk('public')->path($path))
        : abort(404))->where('path', '.*');
    useWorkbenchSite();

    $photo = static function (string $name): Media {
        $media = Media::factory()->create(['name' => $name, 'path' => "media/{$name}/{$name}.webp", 'thumb_path' => "media/{$name}/thumb.webp", 'width' => 1600, 'height' => 1067]);
        Storage::disk('public')->put($media->path, (string) file_get_contents(photo(1600, 1067, 'webp')));
        Storage::disk('public')->put((string) $media->thumb_path, (string) file_get_contents(photo(540, 360, 'webp')));

        return $media;
    };

    // The youth photo is on two pages, so it comes first; the pattern is on Onze teams, before Locatie in the menu.
    $this->youth = $photo('teamfoto-jeugd');
    $this->pattern = $photo('patroon-krijt');
    $this->camera = $photo('img-4821');

    $this->teams = Page::factory()->published()->at('/teams')->atPosition(1)->withStrips([
        storedStrip('hero', ['kop' => 'Onze jeugd', 'intro' => '<p>Onze jeugd traint op woensdag.</p>', 'foto' => $this->youth->id]),
        storedStrip('hero', ['kop' => 'Achtergrond', 'foto' => $this->pattern->id]),
    ])->create(['title' => 'Onze teams']);
    $this->locatie = Page::factory()->published()->at('/locatie')->atPosition(2)->withStrips([
        storedStrip('hero', ['kop' => 'Parkeren', 'intro' => '<p>Parkeren kan gratis naast de hal.</p>', 'foto' => $this->camera->id]),
        storedStrip('hero', ['kop' => 'De jeugd', 'foto' => $this->youth->id]),
    ])->create(['title' => 'Locatie']);
    SyncMediaUsage::run($this->teams);
    SyncMediaUsage::run($this->locatie);

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
});

/**
 * The alt texts of the photos of a page of the site, in order.
 */
function siteAlts(string $path): string
{
    return "async () => { const html = await fetch('{$path}').then((response) => response.text()); return [...new DOMParser().parseFromString(html, 'text/html').querySelectorAll('[data-cms-strip] img')].map((image) => image.getAttribute('alt')); }";
}

it('works through three images, one of them decorative, after which the site shows their alt texts', function (): void {
    $screen = visit('/made-cms/alt-texts')->resize(1280, 1600);

    $screen->assertSeeIn('[data-filter="missing"]', '3 zonder alt-tekst')
        ->assertSeeIn('.altpaneel .eyebrow', 'Afbeelding 1 van 3')
        ->assertSeeIn('#made-cms-alt-naam', 'teamfoto-jeugd.webp')
        ->assertSeeIn('.altomheen', 'Onze jeugd traint op woensdag.')
        ->assertSeeIn('.metapaneel-noot', 'Geldt op beide pagina’s waar hij staat.')
        ->click('[data-alt-suggest]');

    expect($screen->script("() => [document.querySelector('#made-cms-alt').value, document.activeElement.id, document.querySelector('[data-alt-count]').textContent]"))
        ->toBe(['Teamfoto jeugd.', 'made-cms-alt', '15 / 125'])
        ->and($screen->script("() => document.querySelector('[data-slot=\"alt-photo\"]').naturalWidth > 0"))->toBeTrue();

    $screen->type('#made-cms-alt', 'Jeugdspelers in clubtenue aan de tafels')
        ->click('.altpaneel button[type="submit"]')
        ->assertSee('De alt-tekst van teamfoto-jeugd staat live.')
        ->assertSeeIn('.altpaneel .eyebrow', 'Afbeelding 2 van 3')
        ->assertSeeIn('.metavoortgang-tekst', '1 van 3 gedaan')
        ->assertSeeIn('#made-cms-alt-naam', 'patroon-krijt.webp')
        ->click('[data-alt-decorative]');

    expect($screen->script("() => document.querySelector('#made-cms-alt').disabled"))->toBeTrue();

    $screen->click('.altpaneel button[type="submit"]')
        ->assertSee('Afbeelding patroon-krijt staat nu als decoratief op de site.')
        ->assertSeeIn('.altpaneel .eyebrow', 'Afbeelding 3 van 3')
        ->assertSeeIn('.altgeenvoorstel', 'Geen voorstel: de bestandsnaam (img-4821) zegt niets over wat erop staat.')
        ->type('#made-cms-alt', 'De parkeerplaats naast de ingang van de hal')
        ->click('.altpaneel button[type="submit"]')
        ->assertSee('Elke afbeelding is beschreven, of bewust overgeslagen.')
        ->assertSeeIn('.altnakijken', 'Decoratief — schermlezers slaan hem over')
        ->assertNoJavaScriptErrors();

    expect($screen->script(siteAlts('/teams')))->toBe(['Jeugdspelers in clubtenue aan de tafels', ''])
        ->and($screen->script(siteAlts('/locatie')))->toBe(['De parkeerplaats naast de ingang van de hal', 'Jeugdspelers in clubtenue aan de tafels']);
});

it('turns the meter amber past the advised length and red past what an alt text holds', function (): void {
    $screen = visit('/made-cms/alt-texts')->resize(1280, 1600);
    $meter = "() => [document.querySelector('[data-alt-bar]').className, document.querySelector('[data-alt-bar] .metabalk-vulling').getAttribute('width'), document.querySelector('[data-alt-said]').textContent]";

    $screen->type('#made-cms-alt', str_repeat('a', 100));

    expect($screen->script($meter))->toBe(['metabalk past', '80', '100 van de 125 tekens.']);

    $screen->type('#made-cms-alt', str_repeat('a', 130));

    expect($screen->script($meter))->toBe(['metabalk krap', '100', '130 tekens: lang. Een schermlezer leest hem helemaal voor; houd het bij 125.']);

    $screen->type('#made-cms-alt', str_repeat('a', 256));

    expect($screen->script($meter))->toBe(['metabalk te-lang', '100', '256 tekens: te lang. Een alt-tekst mag hoogstens 255 tekens zijn.']);

    $screen->click('.altpaneel button[type="submit"]')
        ->assertSeeIn('.veld-fout', 'Een alt-tekst mag hoogstens 255 tekens zijn.')
        ->assertNoJavaScriptErrors();

    expect($this->youth->refresh()->alt)->toBeNull();
});

it('shows the screen in the dark, the orphan with a dashed border', function (): void {
    $orphan = Media::factory()->create(['name' => 'clubkampioenschappen-2026-3']);
    $screen = visit('/made-cms/alt-texts?file='.$orphan->id)->inDarkMode();

    expect($screen->script("() => [getComputedStyle(document.body).backgroundColor, getComputedStyle(document.querySelector('.altpaneel')).backgroundColor, getComputedStyle(document.querySelector('.altwees')).backgroundColor, getComputedStyle(document.querySelector('.altwees')).borderTopStyle]"))
        ->toBe(['rgb(14, 43, 38)', 'rgb(27, 61, 54)', 'rgb(27, 61, 54)', 'dashed']);
});
