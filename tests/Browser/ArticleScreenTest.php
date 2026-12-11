<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Access\Enums\Role;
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
    $this->writer = Editor::factory()->withRoles(Role::ContentManager)->create(['name' => 'Muriël de Graaf']);
    $this->article = Page::factory()->article($this->overview)->published()->datedAt(CarbonImmutable::parse('2026-10-15 10:12'))
        ->at('/nieuws/open-dag')
        ->create(['title' => 'Open *dag*', 'slug' => 'open-dag', 'summary' => 'Kom langs.', 'author_id' => $this->writer->id]);

    $this->actingAs($this->writer, 'made-cms');
});

/**
 * A JavaScript expression for an element in a card of the screen of an article, by the id of its heading.
 */
function inArticleCard(string $card, string $selector): string
{
    return "document.querySelector('section[aria-labelledby=\"made-cms-{$card}\"] {$selector}')";
}

it('says the basics are not saved while they differ, not after typing back, and saved after Opslaan', function (): void {
    $screen = visit('/made-cms/news/'.$this->article->id)->resize(1280, 900);
    $unsaved = inArticleCard('basis', '[data-unsaved-stand]').'.hidden';

    expect($screen->script("() => {$unsaved}"))->toBeTrue();

    $screen->type('#made-cms-title', 'Open dag op *zondag*');

    expect($screen->script(waitUntil("! {$unsaved}")))->toBeTrue();

    $screen->type('#made-cms-title', 'Open *dag*');

    expect($screen->script(waitUntil($unsaved)))->toBeTrue();

    $screen->type('#made-cms-title', 'Open dag op *zondag*')
        ->click('section[aria-labelledby="made-cms-basis"] button[type="submit"]')
        ->assertSeeIn('section[aria-labelledby="made-cms-basis"] [role="status"][data-saved-stand]', 'Opgeslagen');

    expect($screen->script('() => location.hash'))->toBe('#made-cms-basis')
        ->and($this->article->refresh()->title)->toBe('Open dag op *zondag*');

    $screen->assertSeeIn('#made-cms-titel', 'Open dag op zondag')
        ->assertNoJavaScriptErrors();
});

it('moves a live article to a free address when the one typed is taken, and says the old address sends on', function (): void {
    Page::factory()->article($this->overview)->at('/nieuws/toernooi')->create(['slug' => 'toernooi']);
    $screen = visit('/made-cms/news/'.$this->article->id)->resize(1280, 900);

    $screen->type('#made-cms-slug', 'toernooi')
        ->click('section[aria-labelledby="made-cms-basis"] button[type="submit"]')
        ->assertSee('We vulden een vrij adres in: sla het zo op, of pas het aan.')
        ->assertValue('#made-cms-slug', 'toernooi-2');

    expect($screen->script('() => ! '.inArticleCard('basis', '[data-unsaved-stand]').'.hidden'))->toBeTrue();

    $screen->click('section[aria-labelledby="made-cms-basis"] button[type="submit"]')
        ->assertSee('/nieuws/open-dag stuurt nu door naar /nieuws/toernooi-2, permanent.');

    expect($this->article->refresh()->route?->path)->toBe('/nieuws/toernooi-2');

    $screen->assertNoJavaScriptErrors();
});

it('follows the summary in the sketch and the counter, and puts a photo from the picker in the list, not in the shared link', function (): void {
    $screen = visit('/made-cms/news/'.$this->article->id)->resize(1280, 900);

    $screen->type('#made-cms-summary', 'Kom langs op zondag, de koffie staat klaar.');

    expect($screen->script(waitUntil(inArticleCard('lijst', '[data-slot="share-description"]').".textContent === 'Kom langs op zondag, de koffie staat klaar.'")))->toBeTrue()
        ->and($screen->script('() => '.inArticleCard('lijst', '[data-teller="summary"]').'.textContent.trim()'))->toBe('43 van 155 tekens.')
        ->and($screen->script('() => '.inArticleCard('lijst', '[data-slot="share-title"]').'.innerHTML'))->toBe('Open <em>dag</em>')
        ->and($screen->script('() => ! '.inArticleCard('lijst', '[data-unsaved-stand]').'.hidden'))->toBeTrue();

    $screen->click('section[aria-labelledby="made-cms-lijst"] [data-slot="share-pick"]');

    expect($screen->script(waitUntil(pickerShows(['training-dinsdag']))))->toBeTrue();

    $screen->click(pickerTile($this->training))
        ->click('[data-slot="media-picker-use"]');

    expect($screen->script(waitUntil('! '.inArticleCard('lijst', '[data-slot="share-preview"]').'.hidden && '.inArticleCard('lijst', '[data-slot="share-preview-image"]').'.naturalWidth > 0')))->toBeTrue()
        ->and($screen->script('() => '.inArticleCard('lijst', '[data-slot="share-name"]').'.textContent'))->toBe('training-dinsdag.webp')
        ->and($screen->script("() => document.querySelector('#made-cms-share [data-slot=\"share-name\"]').textContent"))->not->toBe('training-dinsdag.webp');

    $screen->click('section[aria-labelledby="made-cms-lijst"] [data-slot="share-save"]')
        ->assertSeeIn('section[aria-labelledby="made-cms-lijst"] [role="status"][data-saved-stand]', 'Opgeslagen');

    expect($screen->script('() => location.hash'))->toBe('#made-cms-lijst')
        ->and($this->article->refresh())->photo_id->toBe($this->training->id)->share_image_id->toBeNull()
        ->and($this->article->summary)->toBe('Kom langs op zondag, de koffie staat klaar.');

    $screen->assertNoJavaScriptErrors();
});

it('shows the summary in google while the description is empty, and the description once it is typed', function (): void {
    $screen = visit('/made-cms/news/'.$this->article->id)->resize(1280, 900);

    $screen->assertSeeIn('[data-meta-preview="description"]', 'Kom langs.')
        ->assertSeeIn('[data-meta-count="description"]', '10 van 155 tekens · uit het bericht')
        ->assertSeeIn('#made-cms-share [data-slot="share-description"]', 'Kom langs.');

    $screen->type('#made-cms-meta_description', 'Zondag open dag bij de club.')
        ->assertSeeIn('[data-meta-preview="description"]', 'Zondag open dag bij de club.')
        ->assertSeeIn('[data-meta-count="description"]', '28 van 155 tekens')
        ->assertSeeIn('#made-cms-share [data-slot="share-description"]', 'Zondag open dag bij de club.');

    $screen->clear('#made-cms-meta_description')
        ->assertSeeIn('[data-meta-preview="description"]', 'Kom langs.')
        ->assertSeeIn('[data-meta-count="description"]', '10 van 155 tekens · uit het bericht')
        ->assertNoJavaScriptErrors();
});

it('uploads a photo for the list through the crop step and saves it', function (): void {
    $screen = visit('/made-cms/news/'.$this->article->id)->resize(1280, 900);

    $screen->attach('section[aria-labelledby="made-cms-lijst"] [data-slot="share-upload"] [data-slot="upload-input"]', photo(1200, 800, 'jpg', 'Open dag.jpg'));

    expect($screen->script(waitUntil("document.querySelector('[data-media-crop]').open")))->toBeTrue();

    $screen->type('[data-slot="crop-alt"]', 'Bezoekers op de open dag')
        ->click('[data-slot="crop-keep"]');

    expect($screen->script(waitUntil(inArticleCard('lijst', '[data-slot="share-name"]').".textContent === 'open-dag.webp' && ".inArticleCard('lijst', '[data-slot="share-upload"]').'.hidden')))->toBeTrue();

    $screen->click('section[aria-labelledby="made-cms-lijst"] [data-slot="share-save"]')
        ->assertSeeIn('section[aria-labelledby="made-cms-lijst"] [role="status"][data-saved-stand]', 'Opgeslagen')
        ->assertNoJavaScriptErrors();

    $uploaded = Media::query()->where('name', 'open-dag')->sole();

    expect($this->article->refresh()->photo_id)->toBe($uploaded->id)
        ->and($uploaded->alt)->toBe('Bezoekers op de open dag');
});

it('fits a phone, in the dark too', function (): void {
    $this->writer->forceFill(['theme' => 'dark'])->save();
    $screen = visit('/made-cms/news/'.$this->article->id)->resize(390, 844);

    expect($screen->script('() => document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue()
        ->and($screen->script("() => document.querySelector('section[aria-labelledby=\"made-cms-lijst\"] .schets').getBoundingClientRect().bottom <= document.querySelector('section[aria-labelledby=\"made-cms-lijst\"] .berichtstap-velden').getBoundingClientRect().top"))->toBeTrue()
        ->and($screen->script("() => getComputedStyle(document.querySelector('section[aria-labelledby=\"made-cms-lijst\"]')).backgroundColor !== 'rgb(255, 255, 255)'"))->toBeTrue();

    $screen->assertNoJavaScriptErrors();
});
