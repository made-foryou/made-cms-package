<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Forms\Actions\CloseForm;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Exceptions\FormNotOpen;
use Made\CmsPackage\Forms\Models\Form;

it('closes an open form, by the editor who closed it, and keeps when', function (): void {
    $this->freezeSecond();
    $editor = Editor::factory()->create();
    $form = Form::factory()->open()->create();

    $closed = CloseForm::run($form, $editor->id);

    expect($closed->state)->toBe(FormState::Closed)
        ->and($closed->closed_at?->equalTo(now()))->toBeTrue()
        ->and($closed->updated_by)->toBe($editor->id)
        ->and($form->fresh()?->state)->toBe(FormState::Closed);
});

it('leaves a closed form as it is, with the moment it closed', function (): void {
    $form = Form::factory()->closed()->create(['closed_at' => CarbonImmutable::parse('2026-12-01 10:00:00')]);

    $closed = CloseForm::run($form, Editor::factory()->create()->id);

    expect($closed->state)->toBe(FormState::Closed)
        ->and($closed->closed_at?->equalTo(CarbonImmutable::parse('2026-12-01 10:00:00')))->toBeTrue()
        ->and($closed->updated_by)->toBeNull();
});

it('refuses to close a draft, as it never took submissions', function (): void {
    $form = Form::factory()->create();

    expect(fn () => CloseForm::run($form))->toThrow(fn (FormNotOpen $refused) => expect($refused->formId)->toBe($form->id));

    expect($form->fresh()?->state)->toBe(FormState::Draft);
});
