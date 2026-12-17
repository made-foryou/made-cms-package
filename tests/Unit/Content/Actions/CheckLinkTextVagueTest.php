<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\CheckLinkTextVague;
use Made\CmsPackage\Content\Enums\LinkTextSource;

it('says a link text says nothing, however it is written', function (string $text): void {
    expect(CheckLinkTextVague::run($text, LinkTextSource::Text))->toBeTrue()
        ->and(CheckLinkTextVague::run($text, LinkTextSource::Button))->toBeTrue();
})->with(['hier', 'Hier', ' klik  hier ', 'Lees meer', 'Lees meer →', 'lees meer…', '“deze link”', 'Meer info.', 'Click here', 'Read more »']);

it('leaves a text that says where the link goes alone', function (?string $text): void {
    expect(CheckLinkTextVague::run($text, LinkTextSource::Text))->toBeFalse();
})->with(['Lees meer over de zaal', 'hier vind je de zaal', 'Lid worden', 'Hierden', '→', '', null]);

it('judges only what a visitor reads', function (LinkTextSource $source): void {
    expect(CheckLinkTextVague::run('Lees meer', $source))->toBeFalse();
})->with([LinkTextSource::Summary, LinkTextSource::Label]);
