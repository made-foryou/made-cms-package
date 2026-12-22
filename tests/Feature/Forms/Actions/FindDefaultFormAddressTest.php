<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Actions\FindDefaultFormAddress;

it('gives the default address as the site set it, without the spaces around it', function (mixed $set, ?string $expected): void {
    config(['made-cms-package.forms.mail_to' => $set]);

    expect(FindDefaultFormAddress::run())->toBe($expected);
})->with([
    'an address' => [' info@example.org ', 'info@example.org'],
    'no address, for whoever tells the site so' => ['info@', 'info@'],
    'empty' => ['  ', null],
    'none' => [null, null],
]);
