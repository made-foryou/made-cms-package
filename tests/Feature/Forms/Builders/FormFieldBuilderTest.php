<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

it('reads the current fields of one form in their order, the first made first for the same place', function (): void {
    $form = Form::factory()->create();
    $email = FormField::factory()->for($form)->atPosition(1)->create();
    $name = FormField::factory()->for($form)->atPosition(0)->create();
    $message = FormField::factory()->for($form)->atPosition(1)->create();
    FormField::factory()->for($form)->atPosition(0)->removed()->create();
    FormField::factory()->atPosition(0)->create();

    expect(FormField::query()->ofForm($form->id)->current()->inOrder()->pluck('id')->all())
        ->toBe([$name->id, $email->id, $message->id]);
});

it('reads the keys of every field of a form, also of the fields it removed', function (): void {
    $form = Form::factory()->create();
    FormField::factory()->for($form)->withKey('naam')->create();
    FormField::factory()->for($form)->withKey('telefoon')->removed()->create();
    FormField::factory()->withKey('bericht')->create();

    expect(FormField::query()->ofForm($form->id)->keys())->toEqualCanonicalizing(['naam', 'telefoon']);
});
