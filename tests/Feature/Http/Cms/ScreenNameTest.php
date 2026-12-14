<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Http\Cms\ScreenName;
use Made\CmsPackage\Tests\Fixtures\Collections\InlineCollection;

it('names the news screen after the label the site gives its collection', function (): void {
    useCollectionsWith(new InlineCollection('nieuws', name: 'Blog'));

    expect(ScreenName::of(Screen::News))->toBe('Blog');
});

it('names the news screen by its own name on a site without a collection', function (): void {
    useCollectionsWith();

    expect(ScreenName::of(Screen::News))->toBe('Nieuws');
});

it('names every other screen by its own name', function (Screen $screen): void {
    useCollectionsWith(new InlineCollection('nieuws', name: 'Blog'));

    expect(ScreenName::of($screen))->toBe($screen->label());
})->with([Screen::Pages, Screen::Media, Screen::Messages, Screen::MetaTags]);
