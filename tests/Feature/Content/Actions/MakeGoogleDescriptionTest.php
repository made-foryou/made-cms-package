<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\MakeFallbackDescription;
use Made\CmsPackage\Content\Actions\MakeGoogleDescription;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
    $this->overview = Page::factory()->published()->at('/nieuws')->create(['slug' => 'nieuws']);
});

it('gives a page its own description and nothing without one', function (): void {
    $page = Page::factory()->published()->at('/teams')
        ->withStrips([storedStrip('hero', ['intro' => 'Alle teams van de club spelen op dinsdag en donderdag.'])])
        ->create();
    $described = Page::factory()->published()->at('/club')->withMeta(null, 'Alles over de club.')->create();

    expect(MakeFallbackDescription::run($page))->toBeNull()
        ->and(MakeGoogleDescription::run($page))->toBeNull()
        ->and(MakeGoogleDescription::run($described))->toBe('Alles over de club.');
});

it('gives an article its own description before its summary', function (): void {
    $article = Page::factory()->article($this->overview)->published()->at('/nieuws/open-dag')
        ->withMeta(null, 'Kom zondag naar de open dag.')
        ->create(['summary' => 'Honderd bezoekers speelden mee.']);

    expect(MakeGoogleDescription::run($article))->toBe('Kom zondag naar de open dag.')
        ->and(MakeFallbackDescription::run($article))->toBe('Honderd bezoekers speelden mee.');
});

it('gives an article without a description of its own its summary', function (): void {
    $article = Page::factory()->article($this->overview)->published()->at('/nieuws/open-dag')
        ->withStrips([storedStrip('hero', ['intro' => 'De open dag was een groot succes.'])])
        ->create(['summary' => 'Honderd bezoekers speelden mee.']);

    expect(MakeGoogleDescription::run($article))->toBe('Honderd bezoekers speelden mee.');
});

it('gives an article without a summary the opening of its published text, never its draft', function (): void {
    $article = Page::factory()->article($this->overview)->published()->at('/nieuws/open-dag')
        ->withStrips([storedStrip('hero', ['kop' => 'Open dag', 'intro' => 'De open dag was een groot succes. Honderd bezoekers speelden mee.'])])
        ->withDraft([storedStrip('hero', ['intro' => 'Een nieuwe tekst die nog in het concept van het bericht staat.'])])
        ->create();

    expect(MakeGoogleDescription::run($article))->toBe('De open dag was een groot succes. Honderd bezoekers speelden mee.');
});

it('gives an article without a summary or a text nothing', function (): void {
    $article = Page::factory()->article($this->overview)->published()->at('/nieuws/open-dag')->create();

    expect(MakeGoogleDescription::run($article))->toBeNull();
});
