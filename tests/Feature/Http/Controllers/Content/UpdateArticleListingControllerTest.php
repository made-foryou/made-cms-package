<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Testing\TestResponse;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Enums\PagePlace;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaUsage;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    $this->travelTo(CarbonImmutable::parse('2026-10-22 12:00:00'));
    useCollections();
    $this->overview = newsOverview();
    $this->writer = Editor::factory()->withRoles(Role::ContentManager)->create();
    $this->actingAs($this->writer, 'made-cms');
    $this->article = Page::factory()->article($this->overview)->at('/nieuws/open-dag')
        ->create(['title' => 'Open dag', 'slug' => 'open-dag', 'summary' => 'Kom langs.']);
});

/**
 * @param  array<string, string>  $fields
 */
function saveArticleListing(Page $article, array $fields): TestResponse
{
    return test()->from('/made-cms/news/'.$article->id)->put('made-cms/news/'.$article->id.'/listing', [
        'photo' => (string) $article->photo_id,
        'summary' => (string) $article->summary,
        ...$fields,
    ]);
}

it('saves the photo and the summary, back at the card, which says so once', function (): void {
    $photo = Media::factory()->create();

    saveArticleListing($this->article, ['photo' => (string) $photo->id, 'summary' => "Kom  langs\nop zondag."])
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-lijst')
        ->assertSessionHasNoErrors();

    $this->article->refresh();

    expect($this->article->photo_id)->toBe($photo->id)
        ->and($this->article->summary)->toBe('Kom langs op zondag.')
        ->and($this->article->updated_by)->toBe($this->writer->id)
        ->and(MediaUsage::query()->where('page_id', $this->article->id)->where('media_id', $photo->id)->value('field'))
        ->toBe(PagePlace::Photo->value);

    $card = fn (): string => str((string) $this->get('made-cms/news/'.$this->article->id)->getContent())
        ->after('<section class="kaart" aria-labelledby="made-cms-lijst">')->before('<section class="kaart"')->value();

    expect($card())->toContain('data-saved-stand')
        ->and($card())->not->toContain('data-saved-stand');
});

it('takes the photo and the summary away when they are left empty', function (): void {
    $photo = Media::factory()->create();
    $this->article->forceFill(['photo_id' => $photo->id])->save();

    saveArticleListing($this->article, ['photo' => '', 'summary' => ''])->assertSessionHasNoErrors();

    expect($this->article->refresh())->photo_id->toBeNull()->summary->toBeNull();
});

it('says it is saved when nothing changed, without noting the editor', function (): void {
    $before = $this->article->updated_at;
    $this->travel(1)->hours();

    saveArticleListing($this->article, [])->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-lijst')->assertSessionHasNoErrors();

    expect($this->article->refresh()->updated_at?->equalTo($before))->toBeTrue();
});

it('refuses a summary longer than google shows, back at the card with what was typed', function (): void {
    $long = str_repeat('a', 156);

    saveArticleListing($this->article, ['summary' => $long])
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-lijst')
        ->assertSessionHasErrors(['summary' => 'Houd de samenvatting op hooguit 155 tekens, zoveel als Google van een omschrijving toont.'])
        ->assertSessionHasInput('summary', $long);

    expect($this->article->refresh()->summary)->toBe('Kom langs.');
});

it('refuses a photo a shared link cannot show, with the reason, and keeps what the article had', function (Closure $file, string $error): void {
    $kept = Media::factory()->create();
    $this->article->forceFill(['photo_id' => $kept->id])->save();

    saveArticleListing($this->article, ['photo' => (string) $file(), 'summary' => 'Anders.'])
        ->assertRedirect('/made-cms/news/'.$this->article->id.'#made-cms-lijst')
        ->assertSessionHasErrors(['photo' => $error]);

    expect($this->article->refresh())->photo_id->toBe($kept->id)->summary->toBe('Kom langs.');
})->with([
    'a file that is gone' => [fn (): int => missingId(), 'Deze foto staat niet meer in Media. Kies een andere.'],
    'a document' => [fn (): int => Media::factory()->document()->create()->id, 'Dit bestand is geen afbeelding. Kies een foto.'],
    'a drawing' => [fn (): int => Media::factory()->create(['mime' => 'image/svg+xml'])->id, 'Een svg kan niet bij een bericht: apps tonen hem niet bij een gedeelde link. Kies een foto, bijvoorbeeld jpg, png of webp.'],
    'no id' => [fn (): string => 'foto', 'Kies een foto uit Media.'],
]);

it('shows the card again with what was typed, not saved, after a refusal', function (): void {
    saveArticleListing($this->article, ['summary' => str_repeat('a', 156)]);

    $card = str((string) $this->get('made-cms/news/'.$this->article->id)->getContent())
        ->after('<section class="kaart" aria-labelledby="made-cms-lijst">')->before('<section class="kaart"')->value();

    expect($card)
        ->toContain(str_repeat('a', 156).'</textarea>')
        ->toContain('<p class="veld-fout" id="made-cms-summary-fout">')
        ->not->toMatch('/data-unsaved-stand\s+hidden/');
});

it('refuses an editor who does not open the news, and answers 404 for a page of the tree', function (): void {
    $page = Page::factory()->at('/over-ons')->create();

    $this->put('made-cms/news/'.$page->id.'/listing', ['photo' => '', 'summary' => 'Anders.'])->assertNotFound();

    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms')
        ->put('made-cms/news/'.$this->article->id.'/listing', ['photo' => '', 'summary' => 'Anders.'])
        ->assertForbidden();

    expect($this->article->refresh()->summary)->toBe('Kom langs.');
});

it('sends a guest to the login', function (): void {
    auth('made-cms')->logout();

    $this->put('made-cms/news/'.$this->article->id.'/listing', ['photo' => '', 'summary' => 'Anders.'])
        ->assertRedirect(route('made-cms-package.login'));
});
