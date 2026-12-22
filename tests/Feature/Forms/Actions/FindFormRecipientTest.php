<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Actions\FindFormRecipient;
use Made\CmsPackage\Forms\Models\Form;

it('sends a submission to the address of the form itself', function (): void {
    config(['made-cms-package.forms.mail_to' => 'info@example.org']);

    expect(FindFormRecipient::run(Form::factory()->mailingTo('training@example.org')->create()))->toBe('training@example.org');
});

it('sends a submission of a form without an address to the default address of that moment', function (): void {
    $form = Form::factory()->create();

    config(['made-cms-package.forms.mail_to' => 'info@example.org']);
    expect(FindFormRecipient::run($form))->toBe('info@example.org');

    config(['made-cms-package.forms.mail_to' => 'secretaris@example.org']);
    expect(FindFormRecipient::run($form))->toBe('secretaris@example.org');
});

it('knows no one without an address of the form and without a default address', function (mixed $default): void {
    config(['made-cms-package.forms.mail_to' => $default]);

    expect(FindFormRecipient::run(Form::factory()->create()))->toBeNull();
})->with([null, '', '  ']);

it('knows no one when the default address is no address mail can go to', function (): void {
    config(['made-cms-package.forms.mail_to' => 'info@']);

    expect(FindFormRecipient::run(Form::factory()->create()))->toBeNull()
        ->and(FindFormRecipient::run(Form::factory()->mailingTo('training@example.org')->create()))->toBe('training@example.org');
});

it('takes the default address without the spaces around it', function (): void {
    config(['made-cms-package.forms.mail_to' => ' info@example.org ']);

    expect(FindFormRecipient::run(Form::factory()->create()))->toBe('info@example.org');
});
