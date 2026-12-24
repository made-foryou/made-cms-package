<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\TypedAnswer;
use Made\CmsPackage\Forms\Data\TypedLine;
use Made\CmsPackage\Forms\Kinds\ChoiceRules;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

/**
 * What a visitor filled in, as text under the label of each field, for a visitor whose form was not taken and who
 * would lose it otherwise. An answer the field takes reads as it does in the mail of a submission, any other as it was
 * typed; a field left empty is left out.
 */
final class ReadBackAnswers
{
    use AsAction;

    /**
     * @param  string  $key  the key of the form
     * @param  array<array-key, mixed>  $sent  the answers by the key of their field, unchecked
     * @return list<TypedLine>
     */
    public function handle(string $key, array $sent): array
    {
        $form = Form::query()->withKey($key)->first();

        if ($form === null) {
            return [];
        }

        $checked = CheckAnswers::run($form, $sent);
        $lines = [];

        foreach (FormField::query()->ofForm($form->id)->current()->inOrder()->get() as $field) {
            $rules = $field->kind->rules();
            $answer = $checked->answers[$field->key] ?? null;
            $text = $answer === null ? $this->asTyped($rules->typed($sent[$field->key] ?? null)) : $rules->text($answer, $field->settings);

            if ($text !== null && $text !== '') {
                $lines[] = new TypedLine($field->label, $text);
            }
        }

        return $lines;
    }

    private function asTyped(TypedAnswer $typed): string
    {
        $chosen = array_filter($typed->chosen, static fn (string $option): bool => $option !== ChoiceRules::OTHER);

        return implode(', ', array_filter([$typed->text, ...$chosen, $typed->other], static fn (?string $part): bool => $part !== null));
    }
}
