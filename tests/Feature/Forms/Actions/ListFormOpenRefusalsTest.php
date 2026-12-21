<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Forms\Actions\ListFormOpenRefusals;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\OpenFormRefusal;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

it('lets a form with a field and an address open', function (): void {
    $form = Form::factory()->mailingTo('info@example.org')->create();
    FormField::factory()->for($form)->create();

    expect(ListFormOpenRefusals::run($form))->toBe([]);
});

it('lets a form open that mails to the default address', function (): void {
    config(['made-cms-package.forms.mail_to' => 'info@example.org']);
    $form = Form::factory()->create();
    FormField::factory()->for($form)->create();

    expect(ListFormOpenRefusals::run($form))->toBe([]);
});

it('says why a form cannot open', function (): void {
    config(['made-cms-package.forms.mail_to' => null]);
    $form = Form::factory()->create(['after_sending' => AfterSending::Page]);
    FormField::factory()->for($form)->removed()->create();

    expect(ListFormOpenRefusals::run($form))->toBe([OpenFormRefusal::NoFields, OpenFormRefusal::NoAddress, OpenFormRefusal::NoThanksPage]);
});

it('lets a form open that sends a visitor to a page', function (): void {
    $form = Form::factory()->mailingTo('info@example.org')->create(['after_sending' => AfterSending::Page, 'thanks_link_id' => Link::factory()->create()->id]);
    FormField::factory()->for($form)->create();

    expect(ListFormOpenRefusals::run($form))->toBe([]);
});

it('needs no page for a form that thanks with a text', function (): void {
    $form = Form::factory()->mailingTo('info@example.org')->create(['after_sending' => AfterSending::Message, 'thanks_link_id' => null]);
    FormField::factory()->for($form)->create();

    expect(ListFormOpenRefusals::run($form))->toBe([]);
});
