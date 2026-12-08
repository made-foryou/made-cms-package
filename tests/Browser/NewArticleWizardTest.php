<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\UploadMedia;
use Made\CmsPackage\Content\Data\UploadedMedia;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    Storage::fake('public');

    // The fake media disk has no address of its own: this serves its files, so a thumbnail loads. Before the routes of
    // the site, whose catch-all would take the address.
    Route::get('storage/{path}', fn (string $path) => response()->file(Storage::disk('public')->path($path)))->where('path', '.*');
    useWorkbenchSite();

    $this->overview = newsOverview();
    $this->training = UploadMedia::run(new UploadedMedia(photo(1600, 1067, 'jpg', 'Training dinsdag.jpg'), 'Training dinsdag.jpg'));

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/**
 * A JavaScript expression for a slot of the photo field or the sketch of the second step.
 */
function articleSlot(string $slot): string
{
    return "document.querySelector('[data-stap=\"2\"] [data-slot=\"share-{$slot}\"]')";
}

/**
 * The article the steps created, with its address.
 */
function newArticle(string $title): Page
{
    return Page::query()->articles('nieuws')->with('route')->where('title', $title)->sole();
}

/**
 * Drops a photo onto the photo field, as a browser does with a file from the desktop.
 */
function dropPhotoOnArticle(string $name): string
{
    $bytes = base64_encode((string) file_get_contents(photo(1200, 800, 'jpg', $name)));

    return <<<JS
        () => {
            const transfer = new DataTransfer();
            const zone = document.querySelector('[data-stap="2"] [data-slot="share-drop"]');

            transfer.items.add(new File([Uint8Array.from(atob('{$bytes}'), (c) => c.charCodeAt(0))], '{$name}', { type: 'image/jpeg' }));
            zone.dispatchEvent(new DragEvent('dragenter', { bubbles: true, cancelable: true, dataTransfer: transfer }));
            zone.dispatchEvent(new DragEvent('drop', { bubbles: true, cancelable: true, dataTransfer: transfer }));
        }
        JS;
}

it('asks the title and the address first, then the summary beside a sketch that follows both, and keeps everything going back', function (): void {
    $wizard = visit('/made-cms/news/new')->resize(1280, 900);

    $wizard->assertVisible('[data-stap="1"]')
        ->assertMissing('[data-stap="2"]')
        ->assertMissing('[data-slug-veld]')
        ->assertSeeIn('[data-stapnoot]', 'Stap 1 van 2')
        ->click('[data-stap="1"] [data-next]')
        ->assertVisible('[data-stap="1"]')
        ->assertMissing('[data-stap="2"]')
        ->type('#made-cms-title', 'De *open* dag & Café');

    expect($wizard->script("() => document.querySelector('[data-slug-preview]').textContent"))->toBe('de-open-dag-cafe');

    $wizard->click('[data-stap="1"] [data-next]')
        ->assertMissing('[data-stap="1"]')
        ->assertVisible('[data-stap="2"]')
        ->assertSeeIn('[data-stapnoot]', 'Stap 2 van 2')
        ->assertVisible('[data-slot="share-no-description"]')
        ->assertSeeIn('[data-teller="summary"]', 'Leeg: de lijst toont dan het begin van de tekst.');

    expect($wizard->script('() => '.articleSlot('title').'.innerHTML'))->toBe('De <em>open</em> dag &amp; Café');

    $wizard->type('#made-cms-summary', 'Kom een balletje slaan.')
        ->assertSeeIn('[data-slot="share-description"]', 'Kom een balletje slaan.')
        ->assertMissing('[data-slot="share-no-description"]')
        ->assertSeeIn('[data-teller="summary"]', '23 van 155 tekens.')
        ->click('[data-stap="2"] [data-back]')
        ->assertVisible('[data-stap="1"]')
        ->assertValue('#made-cms-title', 'De *open* dag & Café')
        ->click('[data-stap="1"] [data-next]')
        ->assertValue('#made-cms-summary', 'Kom een balletje slaan.')
        ->click('[data-slot="share-save"]')
        ->assertSee('Je bericht staat klaar, nog zonder tekst en nog niet zichtbaar.')
        ->assertSee('“De open dag & Café” staat als concept op /nieuws/de-open-dag-cafe.')
        ->assertSee('Nog geen foto.')
        ->assertSee('Open het bericht op de site: het begint al met Tekst.')
        ->assertNoJavaScriptErrors();

    $article = newArticle('De *open* dag & Café');

    expect($article->route?->path)->toBe('/nieuws/de-open-dag-cafe')
        ->and($article->summary)->toBe('Kom een balletje slaan.')
        ->and($article->photo_id)->toBeNull();

    $wizard->click('Nu schrijven op de site');

    expect($wizard->script(waitUntil("document.querySelectorAll('[data-slot=\"structure-list\"] [data-strip]').length === 1")))->toBeTrue();

    $wizard->assertSeeIn('[data-slot="structure-list"]', 'Tekst')
        ->assertSeeIn('.bewerkbalk-pagina', 'De open dag & Café')
        ->assertNoJavaScriptErrors();
});

it('chooses a photo from Media, which the sketch shows, and goes Later to the row of the article', function (): void {
    $wizard = visit('/made-cms/news/new')->resize(1280, 900);

    $wizard->type('#made-cms-title', 'Training')
        ->click('[data-stap="1"] [data-next]')
        ->assertMissing('[data-slot="share-preview"]')
        ->click('[data-slot="share-pick"]');

    expect($wizard->script(waitUntil(pickerShows(['training-dinsdag']))))->toBeTrue()
        ->and($wizard->script("() => document.querySelector('[data-slot=\"media-picker-for\"]').textContent.trim()"))->toBe('voor Foto in Nieuw bericht');

    $wizard->click(pickerTile($this->training))
        ->click('[data-slot="media-picker-use"]');

    expect($wizard->script(waitUntil('! '.articleSlot('preview').'.hidden && '.articleSlot('preview-image').'.naturalWidth > 0')))->toBeTrue();

    $wizard->assertSeeIn('[data-slot="share-name"]', 'training-dinsdag.webp')
        ->assertSeeIn('[data-slot="share-notices"]', 'Alt-tekst ontbreekt.')
        ->assertVisible('[data-slot="share-crop"]')
        ->assertVisible('[data-slot="share-remove"]')
        ->click('[data-slot="share-save"]')
        ->assertSee('Nog geen samenvatting.')
        ->click('Later')
        ->assertSee('Training');

    $article = newArticle('Training');

    expect($article->photo_id)->toBe($this->training->id)
        ->and($wizard->script('() => location.hash'))->toBe('#made-cms-bericht-'.$article->id);

    $wizard->assertNoJavaScriptErrors();
});

it('uploads a photo through the crop step, takes it away again and takes one dragged onto the field', function (): void {
    $wizard = visit('/made-cms/news/new')->resize(1280, 900);

    $wizard->type('#made-cms-title', 'Open dag')
        ->click('[data-stap="1"] [data-next]')
        ->attach('[data-stap="2"] [data-slot="share-upload"] [data-slot="upload-input"]', photo(1200, 800, 'jpg', 'Open dag.jpg'));

    expect($wizard->script(waitUntil("document.querySelector('[data-media-crop]').open")))->toBeTrue();

    $wizard->type('[data-slot="crop-alt"]', 'Bezoekers op de open dag')
        ->click('[data-slot="crop-keep"]');

    expect($wizard->script(waitUntil(articleSlot('name').".textContent === 'open-dag.webp' && ".articleSlot('upload').'.hidden && ! '.articleSlot('preview').'.hidden')))->toBeTrue()
        ->and($wizard->script('() => '.articleSlot('alt-text').'.textContent'))->toBe('Alt: Bezoekers op de open dag');

    $wizard->click('[data-slot="share-remove"]');

    expect($wizard->script('() => ['.articleSlot('value').'.value, '.articleSlot('file').'.hidden, '.articleSlot('empty').'.hidden, '.articleSlot('preview').'.hidden]'))
        ->toBe(['', true, false, true]);

    $wizard->script(dropPhotoOnArticle('Zomer.jpg'));

    expect($wizard->script(waitUntil("document.querySelector('[data-media-crop]').open")))->toBeTrue();

    $wizard->type('[data-slot="crop-alt"]', 'De zaal in de zomer')
        ->click('[data-slot="crop-keep"]');

    expect($wizard->script(waitUntil(articleSlot('name').".textContent === 'zomer.webp' && ".articleSlot('upload').'.hidden')))->toBeTrue();

    $wizard->type('#made-cms-summary', 'Kom langs.')
        ->click('[data-slot="share-save"]')
        ->assertSee('Je bericht staat klaar')
        ->assertDontSee('Nog geen')
        ->assertNoJavaScriptErrors();

    expect(newArticle('Open dag')->photo_id)->toBe(Media::query()->where('name', 'zomer')->sole()->id);
});

it('goes back to the address with a free one filled in when it is taken, and keeps the photo and the summary', function (): void {
    Page::factory()->article($this->overview)->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);
    $wizard = visit('/made-cms/news/new')->resize(1280, 900);

    $wizard->type('#made-cms-title', 'Open dag!')
        ->click('[data-stap="1"] [data-next]')
        ->click('[data-slot="share-pick"]');

    expect($wizard->script(waitUntil(pickerShows(['training-dinsdag']))))->toBeTrue();

    $wizard->click(pickerTile($this->training))
        ->click('[data-slot="media-picker-use"]')
        ->type('#made-cms-summary', 'Kom langs.')
        ->click('[data-slot="share-save"]')
        ->assertVisible('[data-stap="1"]')
        ->assertMissing('[data-stap="2"]')
        ->assertVisible('[data-slug-veld]')
        ->assertValue('#made-cms-slug', 'open-dag-2')
        ->assertSeeIn('[data-stap="1"]', 'We vulden een vrij adres in: maak het bericht zo aan, of pas het aan.');

    expect($wizard->script("() => document.querySelector('[data-slug-preview]').textContent"))->toBe('open-dag-2');

    $wizard->click('[data-stap="1"] [data-next]')
        ->assertValue('#made-cms-summary', 'Kom langs.')
        ->assertSeeIn('[data-slot="share-name"]', 'training-dinsdag.webp')
        ->click('[data-slot="share-save"]')
        ->assertSee('“Open dag!” staat als concept op /nieuws/open-dag-2.')
        ->assertNoJavaScriptErrors();

    $article = newArticle('Open dag!');

    expect($article->route?->path)->toBe('/nieuws/open-dag-2')
        ->and($article->photo_id)->toBe($this->training->id)
        ->and($article->summary)->toBe('Kom langs.');
});

it('opens the step of a refusal: a summary that is too long, and a photo that left Media meanwhile', function (): void {
    $wizard = visit('/made-cms/news/new')->resize(1280, 900);

    $wizard->type('#made-cms-title', 'Uitslagen')
        ->click('[data-stap="1"] [data-next]')
        ->type('#made-cms-summary', str_repeat('Een lange zin. ', 11))
        ->assertSeeIn('[data-teller="summary"]', '164 van 155 tekens. Dat is te lang: maak hem korter.')
        ->click('[data-slot="share-save"]')
        ->assertMissing('[data-stap="1"]')
        ->assertVisible('[data-stap="2"]')
        ->assertSeeIn('[data-stap="2"]', 'Houd de samenvatting op hooguit 155 tekens');

    $wizard->clear('#made-cms-summary')
        ->type('#made-cms-summary', 'De uitslagen van het weekend.')
        ->click('[data-slot="share-pick"]');

    expect($wizard->script(waitUntil(pickerShows(['training-dinsdag']))))->toBeTrue();

    $wizard->click(pickerTile($this->training))
        ->click('[data-slot="media-picker-use"]')
        ->assertSeeIn('[data-slot="share-name"]', 'training-dinsdag.webp');

    // Someone removes the photo from Media while the editor is still on the step.
    Media::query()->whereKey($this->training->id)->delete();

    $wizard->click('[data-slot="share-save"]')
        ->assertMissing('[data-stap="1"]')
        ->assertVisible('[data-stap="2"]')
        ->assertSeeIn('[data-stap="2"] [role="alert"]', 'Deze foto kan niet bij het bericht.')
        ->assertSeeIn('[data-stap="2"] [role="alert"]', 'Deze foto staat niet meer in Media. Kies een andere.')
        ->assertValue('#made-cms-summary', 'De uitslagen van het weekend.')
        ->assertNoJavaScriptErrors();

    expect(Page::query()->articles('nieuws')->count())->toBe(0);
});

it('fits a phone, with the sketch above the fields', function (): void {
    $wizard = visit('/made-cms/news/new')->resize(390, 844);

    $wizard->type('#made-cms-title', 'Open dag')
        ->click('[data-stap="1"] [data-next]')
        ->assertVisible('[data-stap="2"]');

    expect($wizard->script('() => document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue()
        ->and($wizard->script("() => document.querySelector('.schets').getBoundingClientRect().bottom <= document.querySelector('.berichtstap-velden').getBoundingClientRect().top"))->toBeTrue();

    $wizard->assertNoJavaScriptErrors();
});
