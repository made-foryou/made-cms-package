<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Data\FormKey;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Exceptions\InvalidFormDefinition;
use Made\CmsPackage\Forms\Exceptions\UnknownFormField;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

/**
 * Makes the fields of a form those of a checked definition, in its order. Runs inside the transaction of the Action
 * that writes the form, which holds the form locked or made it.
 */
final class SyncFormFields
{
    use AsAction;

    /**
     * The key of a new field whose label has no letter or digit to make one of.
     */
    private const string FALLBACK_KEY = 'veld';

    /**
     * A field with a key the form has is changed, a field without a key is added with a key from its label that no
     * field of the form ever had, and a field of the form the list leaves out is removed: it keeps its row and key. A
     * new form takes the key of a field as given, and a field without a key never gets one given to another field.
     * Only a draft changes the kind of a field: once the form has been open, what visitors sent must still read
     * right under the field, so a field of another kind takes its place as a new field.
     *
     * @param  list<FieldDefinition>  $fields
     * @param  bool  $isNew  whether the form was made in this transaction and has no fields yet
     *
     * @throws UnknownFormField for a key the form does not have, or has only for a field it removed
     * @throws InvalidFormDefinition for another kind of a field of a form that has been open
     */
    public function handle(Form $form, array $fields, bool $isNew = false): void
    {
        $existing = FormField::query()->ofForm($form->id)->inOrder()->get()->keyBy('key');
        $taken = array_fill_keys(array_map(strval(...), $existing->keys()->all()), true);
        $kept = [];

        if ($isNew) {
            foreach ($fields as $definition) {
                if ($definition->key !== null) {
                    $taken[$definition->key] = true;
                }
            }
        }

        foreach ($fields as $position => $definition) {
            $attributes = [
                'kind' => $definition->kind,
                'label' => $definition->label,
                'help' => $definition->help,
                'required' => $definition->required,
                'settings' => $definition->settings,
                'position' => $position,
            ];

            if ($definition->key === null) {
                $key = FormKey::fromText($definition->label, self::FALLBACK_KEY)->firstFree($taken);
                $taken[$key] = true;
                $kept[] = FormField::query()->create(['form_id' => $form->id, 'key' => $key, ...$attributes])->id;

                continue;
            }

            $field = $existing->get($definition->key);

            if ($field === null && $isNew) {
                $kept[] = FormField::query()->create(['form_id' => $form->id, 'key' => $definition->key, ...$attributes])->id;

                continue;
            }

            if ($field === null || $field->removed_at !== null) {
                throw UnknownFormField::in($form->id, $definition->key);
            }

            if ($field->kind !== $definition->kind && $form->state !== FormState::Draft) {
                throw InvalidFormDefinition::at("fields.{$position}.kind", FormDefinitionError::KindFixed);
            }

            $field->fill($attributes)->save();
            $kept[] = $field->id;
        }

        FormField::query()->ofForm($form->id)->current()->whereKeyNot($kept)->update(['removed_at' => now()]);
    }
}
