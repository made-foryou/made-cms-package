<?php

declare(strict_types=1);

use Made\CmsPackage\Forms\Models\Form;

it('finds a form by its key', function (): void {
    $contact = Form::factory()->withKey('contact')->create();
    Form::factory()->withKey('proefles')->create();

    expect(Form::query()->withKey('contact')->value('id'))->toBe($contact->id)
        ->and(Form::query()->withKey('nieuwsbrief')->exists())->toBeFalse();
});

it('reads the forms that take submissions', function (): void {
    $open = Form::factory()->open()->create();
    Form::factory()->create();
    Form::factory()->closed()->create();

    expect(Form::query()->open()->pluck('id')->all())->toBe([$open->id]);
});

it('reads the keys of every form', function (): void {
    Form::factory()->withKey('contact')->create();
    Form::factory()->withKey('proefles')->closed()->create();

    expect(Form::query()->keys())->toEqualCanonicalizing(['contact', 'proefles']);
});

it('lists the forms by their key', function (): void {
    Form::factory()->withKey('zaalhuur')->create();
    Form::factory()->withKey('contact')->create();
    Form::factory()->withKey('proefles')->create();

    expect(Form::query()->alphabetical()->pluck('key')->all())->toBe(['contact', 'proefles', 'zaalhuur']);
});
