<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\SuggestAltText;
use Made\CmsPackage\Content\Data\AltTextSources;
use Made\CmsPackage\Content\Data\AltTextSuggestion;
use Made\CmsPackage\Content\Enums\SuggestionOrigin;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Suggestions\AltTextSource;

/**
 * Binds sources that propose these texts, in this order.
 */
function altSources(?string ...$texts): void
{
    app()->instance(AltTextSources::class, new AltTextSources(array_map(
        static fn (?string $text): AltTextSource => new readonly class($text) implements AltTextSource
        {
            public function __construct(private ?string $text) {}

            public function suggest(Media $media): ?AltTextSuggestion
            {
                return $this->text === null ? null : new AltTextSuggestion($this->text, SuggestionOrigin::FileName);
            }
        },
        $texts,
    )));
}

it('proposes an alt text from the name of the file', function (): void {
    expect(SuggestAltText::run(Media::factory()->make(['name' => 'teamfoto-merwestad-1'])))
        ->toEqual(new AltTextSuggestion('Teamfoto merwestad 1.', SuggestionOrigin::FileName));
});

it('takes the first source with a proposal that fits on one line, squished', function (): void {
    altSources(null, '   ', str_repeat('a', 256), "Spelers aan\nvier tafels", 'Later');

    expect(SuggestAltText::run(Media::factory()->make()))->toEqual(new AltTextSuggestion('Spelers aan vier tafels', SuggestionOrigin::FileName));
});

it('proposes nothing when no source has anything', function (): void {
    expect(SuggestAltText::run(Media::factory()->make(['name' => 'img-4821'])))->toBeNull();
});
