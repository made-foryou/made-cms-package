<?php

declare(strict_types=1);

use Made\CmsPackage\Http\Cms\Words;

it('lists words as one phrase, the last two joined by the word it gets', function (): void {
    expect(Words::list(['Over ons'], 'en'))->toBe('Over ons')
        ->and(Words::list(['Over ons', 'Jeugd'], 'en'))->toBe('Over ons en Jeugd')
        ->and(Words::list(['jpg', 'png', 'webp'], 'of'))->toBe('jpg, png of webp')
        ->and(Words::list([], 'en'))->toBe('');
});

it('names up to three and counts the rest', function (): void {
    expect(Words::few(['Hero'], 'nl'))->toBe('Hero')
        ->and(Words::few(['Hero', 'Kaarten', 'Tekst'], 'nl'))->toBe('Hero, Kaarten en Tekst')
        ->and(Words::few(['Hero', 'Kaarten', 'Tekst', 'Knop', 'Galerij'], 'nl'))->toBe('Hero, Kaarten, Tekst '.trans_choice('made-cms-package::pages.show.list.more', 2));
});
