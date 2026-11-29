<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\FindTextAroundImage;
use Made\CmsPackage\Content\Actions\SyncMediaUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
});

it('takes the running text of the strip that holds the image on its first page', function (): void {
    $photo = Media::factory()->create();
    $teams = Page::factory()->published()->withStrips([
        storedStrip('hero', ['kop' => 'Onze teams', 'intro' => 'Merwestad 1 speelt dit seizoen in de 2e klasse. Het team traint op dinsdag.', 'foto' => $photo->id]),
    ])->create();
    $news = Page::factory()->published()->withStrips([
        storedStrip('hero', ['kop' => 'Nieuws', 'intro' => 'De clubkampioenschappen zijn voorbij.', 'foto' => $photo->id]),
    ])->create();
    SyncMediaUsage::run($teams);
    SyncMediaUsage::run($news);

    expect(FindTextAroundImage::run($photo, [$teams->id, $news->id]))->toBe('Merwestad 1 speelt dit seizoen in de 2e klasse. Het team traint op dinsdag.')
        ->and(FindTextAroundImage::run($photo, [$news->id, $teams->id]))->toBe('De clubkampioenschappen zijn voorbij.');
});

it('reads the working copy, and the summary of a strip without running text', function (): void {
    $photo = Media::factory()->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['kop' => 'Oud', 'intro' => 'De oude tekst.', 'foto' => $photo->id], id: 'h')])
        ->withDraft([storedStrip('hero', ['kop' => 'Parkeren bij de hal', 'foto' => $photo->id], id: 'h')])
        ->create();
    SyncMediaUsage::run($page);

    expect(FindTextAroundImage::run($photo, [$page->id]))->toBe('Parkeren bij de hal');
});

it('takes the text of the item of a list the image is in', function (): void {
    $photo = Media::factory()->create();
    $page = Page::factory()->published()->withStrips([storedStrip('cards', ['kaarten' => [
        ['id' => 'k1', 'titel' => 'Clubavond in de kantine', 'icoon' => null],
        ['id' => 'k2', 'titel' => 'De jeugd', 'icoon' => $photo->id],
    ]])])->create();
    SyncMediaUsage::run($page);

    expect(FindTextAroundImage::run($photo, [$page->id]))->toBe('De jeugd');
});

it('keeps whole sentences up to its limit', function (): void {
    $photo = Media::factory()->create();
    $sentence = str_repeat('Een lange zin over de zaal en de tafels. ', 8);
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['intro' => $sentence, 'foto' => $photo->id])])->create();
    SyncMediaUsage::run($page);

    $text = (string) FindTextAroundImage::run($photo, [$page->id]);

    expect(mb_strlen($text))->toBeLessThanOrEqual(FindTextAroundImage::LIMIT)
        ->and($text)->toEndWith('tafels.');
});

it('finds nothing for an image on no page or only as a share image', function (): void {
    $photo = Media::factory()->create();
    $page = Page::factory()->withShareImage($photo)->create();
    SyncMediaUsage::run($page);

    expect(FindTextAroundImage::run($photo, []))->toBeNull()
        ->and(FindTextAroundImage::run($photo, [$page->id]))->toBeNull();
});
