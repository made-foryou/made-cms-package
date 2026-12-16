<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ListLinkPlaces;
use Made\CmsPackage\Content\Actions\SyncLinkUsage;
use Made\CmsPackage\Content\Data\LinkedPlace;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Enums\LinkTextSource;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Nested\Cards;

beforeEach(function (): void {
    useStripTypes();
});

/**
 * A hero with a button to a destination.
 *
 * @param  array<string, mixed>  $own  how the link opens here, where it differs
 * @return array<string, mixed>
 */
function heroTo(Link $link, string $id, string $text = 'Lid worden', array $own = []): array
{
    return storedStrip('hero', ['kop' => 'Speel mee', 'actie' => ['text' => $text, 'link' => ['link' => $link->id, ...$own]]], id: $id);
}

/**
 * @param  list<array<string, mixed>>  $published
 * @param  list<array<string, mixed>>|null  $draft
 */
function pageLinking(string $title, array $published, ?array $draft = null): Page
{
    $factory = Page::factory()->published()->withStrips($published);
    $page = ($draft === null ? $factory : $factory->withDraft($draft))->create(['title' => $title]);
    SyncLinkUsage::run($page);

    return $page;
}

/**
 * @return list<LinkedPlace>
 */
function placesOf(Link $link): array
{
    return ListLinkPlaces::run(LinkUsage::query()->ofLink($link)->outsideBin()->orderBy('id')->get());
}

it('gives a place in both versions once, with the text of the draft', function (): void {
    $link = Link::factory()->create();
    $page = pageLinking('Teams', [heroTo($link, 'a')], [heroTo($link, 'a', 'Word lid')]);

    $places = placesOf($link);

    expect($places)->toHaveCount(1)
        ->and($places[0]->linkId)->toBe($link->id)
        ->and($places[0]->pageId)->toBe($page->id)
        ->and($places[0]->pageTitle)->toBe('Teams')
        ->and($places[0]->stripId)->toBe('a')
        ->and($places[0]->stripLabel)->toBe('Hero')
        ->and($places[0]->text)->toBe('Word lid')
        ->and($places[0]->source)->toBe(LinkTextSource::Button)
        ->and($places[0]->inPublished)->toBeTrue()
        ->and($places[0]->inDraft)->toBeTrue()
        ->and($places[0]->pageHasDraft)->toBeTrue()
        ->and($places[0]->pagePublished)->toBeTrue();
});

it('says in which version a place is when it is in one', function (): void {
    [$old, $new] = Link::factory()->count(2)->create()->all();
    pageLinking('Teams', [heroTo($old, 'a')], [heroTo($new, 'a')]);

    [$left] = placesOf($old);
    [$coming] = placesOf($new);

    expect([$left->inPublished, $left->inDraft])->toBe([true, false])
        ->and([$coming->inPublished, $coming->inDraft])->toBe([false, true]);
});

it('orders the places by the title of their page as an editor reads it, then by their strip', function (): void {
    $link = Link::factory()->create();
    pageLinking('Teams', [heroTo($link, 'a', 'Oud'), heroTo($link, 'b', 'Eén'), heroTo($link, 'c', 'Twee')], [heroTo($link, 'c', 'Twee'), heroTo($link, 'b', 'Eén')]);
    pageLinking('De *agenda*', [heroTo($link, 'x', 'Nul')]);
    pageLinking('Zaal', [])->delete();

    expect(array_map(static fn (LinkedPlace $place): ?string => $place->text, placesOf($link)))->toBe(['Nul', 'Twee', 'Eén', 'Oud']);
});

it('says how a place opens, and that it differs only when it really opens another way', function (): void {
    $link = Link::factory()->create(['new_tab' => true, 'nofollow' => true]);
    pageLinking('Agenda', [heroTo($link, 'a')]);
    pageLinking('Bond', [heroTo($link, 'b', own: ['new_tab' => false, 'rel' => ['sponsored']])]);
    pageLinking('Contact', [heroTo($link, 'c', own: ['new_tab' => true])]);

    [$follows, $own, $same] = placesOf($link);

    expect($follows->differs)->toBeFalse()
        ->and($follows->options->newTab)->toBeTrue()
        ->and($follows->options->rel)->toBe([LinkRel::Nofollow])
        ->and($own->differs)->toBeTrue()
        ->and($own->options->newTab)->toBeFalse()
        ->and($own->options->rel)->toBe([LinkRel::Sponsored])
        ->and($same->differs)->toBeFalse();
});

it('takes the own choice of the draft, as the editor has it', function (): void {
    $link = Link::factory()->create(['new_tab' => true]);
    pageLinking('Agenda', [heroTo($link, 'a')], [heroTo($link, 'a', own: ['new_tab' => false])]);

    expect(placesOf($link)[0]->options->newTab)->toBeFalse();
});

it('names a strip whose type left the catalogue by its key', function (): void {
    $link = Link::factory()->create(['new_tab' => true]);
    pageLinking('Agenda', [heroTo($link, 'a', own: ['new_tab' => false])]);
    app()->instance(StripTypes::class, new StripTypes([new Cards]));

    [$place] = placesOf($link);

    expect($place->stripLabel)->toBe('hero')
        ->and($place->text)->toBe('Lid worden');
});

it('gives the links of one page in the order of its strips, each destination apart', function (): void {
    [$old, $new] = Link::factory()->count(2)->create()->all();
    $page = pageLinking('Teams', [heroTo($old, 'a'), heroTo($old, 'b')], [heroTo($new, 'b'), heroTo($old, 'a')]);

    $places = ListLinkPlaces::run(LinkUsage::query()->onPage($page)->orderBy('id')->get());

    expect(array_map(static fn (LinkedPlace $place): array => [$place->stripId, $place->linkId, $place->inPublished, $place->inDraft], $places))->toEqualCanonicalizing([
        ['b', $new->id, false, true],
        ['b', $old->id, true, false],
        ['a', $old->id, true, true],
    ])->and($places[2]->stripId)->toBe('a');
});
