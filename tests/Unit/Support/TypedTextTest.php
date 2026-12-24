<?php

declare(strict_types=1);

use Made\CmsPackage\Support\TypedText;

it('tidies what someone typed', function (string $typed, ?string $text): void {
    expect(TypedText::tidy($typed))->toBe($text);
})->with([
    'spaces around it' => ['  Tot op de training!  ', 'Tot op de training!'],
    'the line breaks of a browser' => ["Bedankt!\r\n\r\nTot snel.\r\n", "Bedankt!\n\nTot snel."],
    'a return alone' => ["Bedankt!\rTot snel.", "Bedankt!\nTot snel."],
    'nothing' => ['', null],
    'only white space' => [" \r\n ", null],
]);
