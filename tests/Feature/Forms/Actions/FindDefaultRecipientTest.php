<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Actions\FindDefaultRecipient;

it('gives the default address of the site', function (): void {
    config(['made-cms-package.forms.mail_to' => ' info@example.org ']);

    expect(FindDefaultRecipient::run())->toBe('info@example.org');
});

it('gives nobody when the site set no address, or one no mail can go to', function (mixed $address): void {
    config(['made-cms-package.forms.mail_to' => $address]);

    expect(FindDefaultRecipient::run())->toBeNull();
})->with([null, '', '  ', 'info@']);
