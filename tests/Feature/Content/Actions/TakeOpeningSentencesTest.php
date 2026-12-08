<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\TakeOpeningSentences;
use Made\CmsPackage\Content\Data\PageStrips;

beforeEach(function (): void {
    useStripTypes();
});

/**
 * @param  list<array<string, mixed>>  $strips
 */
function openingOf(array $strips, int $limit = 155): ?string
{
    return TakeOpeningSentences::run(PageStrips::fromArray($strips), $limit);
}

it('takes the first whole sentences of the first running text a visitor sees', function (): void {
    expect(openingOf([
        storedStrip('hero', ['kop' => 'Trainingstijden', 'intro' => "We trainen op dinsdag en donderdag in de sporthal.\nKom gerust een keer vrijblijvend meespelen."]),
        storedStrip('hero', ['intro' => 'Een tweede strook met een andere tekst erin.']),
    ]))->toBe('We trainen op dinsdag en donderdag in de sporthal. Kom gerust een keer vrijblijvend meespelen.');
});

it('takes no more sentences than fit within the limit', function (): void {
    expect(openingOf([storedStrip('hero', ['intro' => 'We trainen op dinsdag en donderdag in de sporthal. Kom gerust een keer meespelen.'])], 60))
        ->toBe('We trainen op dinsdag en donderdag in de sporthal.');
});

it('passes a text by that gives no sentence of some length, and a strip a visitor does not see', function (): void {
    expect(openingOf([
        storedStrip('hero', ['intro' => 'Een tekst die niemand op de pagina ziet staan.'], visible: false),
        storedStrip('hero', ['intro' => 'Kom langs.', 'tekst' => '<p>Wij spelen <strong>tafeltennis</strong> in Dordrecht, voor jong en oud.</p>']),
    ]))->toBe('Wij spelen tafeltennis in Dordrecht, voor jong en oud.');
});

it('takes nothing without sensible text', function (): void {
    expect(openingOf([]))->toBeNull()
        ->and(openingOf([storedStrip('hero', ['intro' => 'Welkom bij de club'])]))->toBeNull();
});
