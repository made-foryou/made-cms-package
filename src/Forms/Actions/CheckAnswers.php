<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\CheckedAnswers;
use Made\CmsPackage\Forms\Exceptions\InvalidAnswer;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

/**
 * The one rule for what a visitor may send to a form: each current field checks its own answer by the rules of its
 * kind (FieldKind::rules()).
 */
final class CheckAnswers
{
    use AsAction;

    /**
     * Checks what a visitor sent, by the key of each field. What the form has no current field for is left out; days
     * count from today, in the time zone of the application.
     *
     * @param  array<string, mixed>  $sent
     */
    public function handle(Form $form, array $sent): CheckedAnswers
    {
        $today = now()->toImmutable()->startOfDay();
        $answers = [];
        $refusals = [];

        foreach (FormField::query()->ofForm($form->id)->current()->inOrder()->get() as $field) {
            try {
                $answers[$field->key] = $field->kind->rules()->check($sent[$field->key] ?? null, $field->settings, $field->required, $today);
            } catch (InvalidAnswer $invalid) {
                $refusals[$field->key] = $invalid->refusal;
            }
        }

        return new CheckedAnswers($answers, $refusals);
    }
}
