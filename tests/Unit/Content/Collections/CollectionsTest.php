<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Exceptions\InvalidCollection;
use Made\CmsPackage\Content\Exceptions\InvalidPageType;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\PageTypes\PageTypes;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Tests\Fixtures\Collections\InlineCollection;
use Made\CmsPackage\Tests\Fixtures\Collections\Valid\News;
use Made\CmsPackage\Tests\Fixtures\PageTypes\NewsOverviewPage;
use Made\CmsPackage\Tests\Fixtures\PageTypes\Valid\TeamPage;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Hero;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Nested\Cards;

const COLLECTION_FIXTURES = __DIR__.'/../../../Fixtures/Collections';

function collectionStrips(): StripTypes
{
    return new StripTypes([new Hero, new Cards]);
}

function collectionPageTypes(): PageTypes
{
    return new PageTypes([new TeamPage, new NewsOverviewPage], collectionStrips());
}

/**
 * @param  list<Collection>  $collections
 */
function collectionCatalogue(array $collections): Collections
{
    return new Collections($collections, collectionPageTypes(), collectionStrips());
}

it('finds the collection in the folder and its sub-folders', function (): void {
    $catalogue = Collections::discover(COLLECTION_FIXTURES.'/Valid', 'Made\CmsPackage\Tests\Fixtures\Collections\Valid', collectionPageTypes(), collectionStrips());

    expect(array_map(static fn (Collection $collection): string => $collection::class, $catalogue->all()))
        ->toBe([News::class]);
});

it('is empty when the folder does not exist', function (): void {
    expect(Collections::discover(COLLECTION_FIXTURES.'/Missing', 'App\Cms\Collections', collectionPageTypes(), collectionStrips())->all())
        ->toBe([]);
});

it('finds a collection by its key and by the type of its overview page', function (): void {
    $news = new News;
    $catalogue = collectionCatalogue([$news]);

    expect($catalogue->find('nieuws'))->toBe($news)
        ->and($catalogue->has('nieuws'))->toBeTrue()
        ->and($catalogue->has('blog'))->toBeFalse()
        ->and($catalogue->ofOverviewType('nieuwsoverzicht'))->toBe($news)
        ->and($catalogue->ofOverviewType('team'))->toBeNull();
});

it('takes the rules of a page type for the strips of its articles', function (): void {
    $news = new News;

    expect($news->allows('hero'))->toBeTrue()
        ->and($news->allows('cards'))->toBeFalse()
        ->and((new InlineCollection('nieuws'))->allows('cards'))->toBeTrue();
});

it('gives the collection of the site, or none', function (): void {
    $news = new News;

    expect(collectionCatalogue([$news])->first())->toBe($news)
        ->and(collectionCatalogue([])->first())->toBeNull();
});

it('gives the collection of the site, or tells the developer that the site has none', function (): void {
    $news = new News;

    expect(collectionCatalogue([$news])->firstOrFail())->toBe($news)
        ->and(fn () => collectionCatalogue([])->firstOrFail())
        ->toThrow(UnknownCollection::class, 'The site defines no collection: add a class that extends Collection to the folder of made-cms-package.collections.path.');
});

it('refuses an unknown key', function (): void {
    expect(fn () => collectionCatalogue([new News])->find('blog'))
        ->toThrow(UnknownCollection::class, 'Collection [blog] is not in the catalogue.');
});

it('refuses a second collection, as long as the CMS has one screen for it', function (): void {
    expect(fn () => collectionCatalogue([new News, new InlineCollection('blog')]))
        ->toThrow(InvalidCollection::class, 'The site defines 2 collections ['.News::class.', '.InlineCollection::class.']; Made CMS takes one for now.');
});

it('refuses an overview page type the site does not define', function (): void {
    expect(fn () => collectionCatalogue([new InlineCollection('nieuws', 'nieuwsarchief')]))
        ->toThrow(InvalidCollection::class, 'Collection ['.InlineCollection::class.'] lists its articles on a page of the type [nieuwsarchief], which is not in the page types.');
});

it('refuses a definition that breaks the rules of a page type', function (InlineCollection $collection, string $message): void {
    expect(fn () => collectionCatalogue([$collection]))
        ->toThrow(InvalidPageType::class, $message);
})->with([
    'a key with capitals' => [fn (): InlineCollection => new InlineCollection('Nieuws'), 'has an invalid key [Nieuws]'],
    'no strip types' => [fn (): InlineCollection => new InlineCollection('nieuws', strips: []), 'allows no strip type'],
    'an unknown strip type' => [fn (): InlineCollection => new InlineCollection('nieuws', strips: ['hero', 'quote']), 'names the strip type [quote], which is not in the catalogue'],
    'a default it does not allow' => [fn (): InlineCollection => new InlineCollection('nieuws', strips: ['hero'], defaults: ['cards']), 'starts with the strip type [cards], which it does not allow'],
]);
