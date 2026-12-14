<?php

declare(strict_types=1);

use Made\CmsPackage\Support\TextSearch;

it('finds everything with an empty search', function (): void {
    expect(TextSearch::finds('', 'Agenda'))->toBeTrue()
        ->and(TextSearch::finds(''))->toBeTrue();
});

it('finds a text that holds the search, whatever the capitals, in any of the texts', function (): void {
    expect(TextSearch::finds('CAFÉ', 'Het café'))->toBeTrue()
        ->and(TextSearch::finds('jeugd', 'Kampioen', '/nieuws/jeugd-kampioen'))->toBeTrue()
        ->and(TextSearch::finds('agenda', 'Kampioen', null))->toBeFalse();
});
