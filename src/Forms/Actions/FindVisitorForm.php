<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Data\ShownField;
use Made\CmsPackage\Forms\Data\ShownForm;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

/**
 * The one rule for what a visitor sees of a form on a page: an open form with its fields, a closed form only as
 * closed, and nothing of a draft or of a key no form has. An editor who edits the page sees a draft too.
 */
final class FindVisitorForm
{
    use AsAction;

    /**
     * @param  bool  $editing  whether an editor looks at the page to edit it
     */
    public function handle(string $key, bool $editing = false): ?ShownForm
    {
        $form = Form::query()->withKey($key)->first();

        // MySQL also finds a form by another spelling of its key (Contact), which nothing can be sent to.
        if ($form === null || $form->key !== $key || ($form->state === FormState::Draft && ! $editing)) {
            return null;
        }

        return new ShownForm(
            key: $form->key,
            state: $form->state,
            thanksMessage: $form->thanks_message,
            fields: $form->state === FormState::Closed ? [] : $this->fields($form),
        );
    }

    /**
     * @return list<ShownField>
     */
    private function fields(Form $form): array
    {
        return array_values(FormField::query()->ofForm($form->id)->current()->inOrder()->get()->map(static fn (FormField $field): ShownField => new ShownField(
            key: $field->key,
            kind: $field->kind,
            label: $field->label,
            help: $field->help,
            required: $field->required,
            attributes: DescribeFieldInput::run(new FieldDefinition($field->kind, $field->label, $field->key, $field->help, $field->required, $field->settings)),
            parts: $field->kind->rules()->parts($field->settings),
        ))->all());
    }
}
