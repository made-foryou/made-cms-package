<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\OpenAltOverview;
use Made\CmsPackage\Content\Actions\SyncMediaUsage;
use Made\CmsPackage\Content\Data\AltRoundPlace;
use Made\CmsPackage\Content\Data\AltSearch;
use Made\CmsPackage\Content\Data\AltTextSuggestion;
use Made\CmsPackage\Content\Enums\AltFilter;
use Made\CmsPackage\Content\Enums\SuggestionOrigin;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
});

/**
 * Images on pages in this order of the priority: the first on three pages, the next on two, the last on one.
 *
 * @return list<Media>
 */
function altRound(Media ...$images): array
{
    foreach ($images as $index => $image) {
        foreach (range(0, count($images) - $index - 1) as $page) {
            $owner = Page::factory()->published()->atPosition($index * 10 + $page)
                ->withStrips([storedStrip('hero', ['kop' => 'Pagina', 'intro' => 'De tekst rond de foto.', 'foto' => $image->id])])
                ->create(['title' => 'Pagina '.$index.'.'.$page]);
            SyncMediaUsage::run($owner);
        }
    }

    return $images;
}

it('opens the first image of the first round of work, with its place, its proposal and the text around it', function (): void {
    [$first, $second] = altRound(
        Media::factory()->create(['name' => 'teamfoto-merwestad-1']),
        Media::factory()->create(),
        Media::factory()->withAlt('Het eerste team')->create(),
    );

    $overview = OpenAltOverview::run(new AltSearch);

    expect($overview->filter)->toBe(AltFilter::Missing)
        ->and($overview->panel?->row->id)->toBe($first->id)
        ->and($overview->panel?->place)->toEqual(new AltRoundPlace(position: 1, total: 2, done: 0, next: $second->id))
        ->and($overview->panel?->suggestion)->toEqual(new AltTextSuggestion('Teamfoto merwestad 1.', SuggestionOrigin::FileName))
        ->and($overview->panel?->around)->toBe('De tekst rond de foto.')
        ->and($overview->panel?->places->pageCount())->toBe(3)
        ->and(array_map(static fn ($row): int => $row->id, $overview->next(6)))->toBe([$second->id])
        ->and($overview->offered())->toBe([AltFilter::Missing, AltFilter::All]);
});

it('counts the images put in order this round, and opens an image of the round at its place', function (): void {
    [$first, $second, $third] = altRound(Media::factory()->create(), Media::factory()->create(), Media::factory()->create());

    $overview = OpenAltOverview::run(new AltSearch(AltFilter::Missing, $second->id, done: 4));

    expect($overview->done)->toBe(3)
        ->and($overview->panel?->place)->toEqual(new AltRoundPlace(position: 5, total: 6, done: 3, next: $third->id));
});

it('opens an image outside the round on its own, in the round of its standing when none was asked', function (): void {
    [$described] = altRound(Media::factory()->withAlt('Het eerste team')->create(), Media::factory()->create());

    $own = OpenAltOverview::run(new AltSearch(AltFilter::Missing, $described->id));
    $asked = OpenAltOverview::run(new AltSearch(fileId: $described->id));

    expect($own->filter)->toBe(AltFilter::Missing)
        ->and($own->panel?->place)->toBeNull()
        ->and($asked->filter)->toBe(AltFilter::Described)
        ->and($asked->panel?->place)->toEqual(new AltRoundPlace(position: 1, total: 1, done: 0, next: null))
        ->and($asked->panel?->suggestion)->toBeNull();
});

it('gives a filter that counts nothing way to the first round of work, and an image that is gone to the first of it', function (): void {
    [$named, $missing] = altRound(Media::factory()->withAlt('img-4821')->create(['name' => 'img-4821']), Media::factory()->create());

    $overview = OpenAltOverview::run(new AltSearch(AltFilter::Decorative, 999_999));

    expect($overview->filter)->toBe(AltFilter::Missing)
        ->and($overview->panel?->row->id)->toBe($missing->id)
        ->and($overview->offered())->toBe([AltFilter::Missing, AltFilter::FileName, AltFilter::All])
        ->and(OpenAltOverview::run(new AltSearch(AltFilter::FileName))->panel?->row->id)->toBe($named->id);
});

it('shows that all is in order without a round when nothing is work and nothing is asked', function (): void {
    [$described, $decorative] = altRound(Media::factory()->withAlt('Het eerste team')->create(), Media::factory()->decorative()->create());

    $overview = OpenAltOverview::run(new AltSearch);

    expect($overview->filter)->toBeNull()
        ->and($overview->panel)->toBeNull()
        ->and($overview->finished())->toBeTrue()
        ->and($overview->offered())->toBe([AltFilter::Described, AltFilter::Decorative, AltFilter::All])
        ->and(array_map(static fn ($row): int => $row->id, $overview->rows->lastDescribed(6)))->toContain($described->id, $decorative->id)
        ->and(OpenAltOverview::run(new AltSearch(AltFilter::Decorative))->panel?->row->id)->toBe($decorative->id);
});

it('is not finished without images', function (): void {
    $overview = OpenAltOverview::run(new AltSearch);

    expect($overview->finished())->toBeFalse()
        ->and($overview->panel)->toBeNull()
        ->and($overview->offered())->toBe([]);
});
