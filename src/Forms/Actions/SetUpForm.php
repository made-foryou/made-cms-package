<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\FormKey;
use Made\CmsPackage\Forms\Data\FormSetup;
use Made\CmsPackage\Forms\Data\FormSetupResult;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Enums\FormSetupOutcome;
use Made\CmsPackage\Forms\Exceptions\FormCannotOpen;
use Made\CmsPackage\Forms\Exceptions\InvalidFormDefinition;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSetupKey;

/**
 * The one way for the code of a site to set up a form, and the one writer of cms_form_setup_keys. Safe to run on
 * every deploy: it makes a form only the first time, and never overwrites what an editor did. It belongs in a seeder
 * after migrate, never in a migration: that would run the code of today on the tables of back then, so a fresh
 * database breaks once a later version adds a column.
 */
final class SetUpForm
{
    use AsAction;

    /**
     * Makes the form when no form has its key and the code never set it up before; then the key is noted, so a form
     * an editor removes stays away. A form with the key stays as it is, also when an editor made it: the code takes
     * it as its own. When the code asks to open the form and it cannot, nothing is written.
     *
     * @throws InvalidFormDefinition naming the form and the field, also at "key" for a key the CMS would never make
     * @throws FormCannotOpen naming the form and what it needs
     */
    public function handle(FormSetup $setup): FormSetupResult
    {
        if (! FormKey::isValid($setup->key)) {
            throw InvalidFormDefinition::at('key', FormDefinitionError::KeyInvalid)->forSetup($setup->key, $setup->definition);
        }

        $existing = Form::query()->withKey($setup->key)->first();

        if ($existing !== null) {
            return $this->existing($setup->key, $existing);
        }

        if (FormSetupKey::query()->withKey($setup->key)->exists()) {
            return new FormSetupResult(FormSetupOutcome::Removed, null);
        }

        try {
            return $this->create($setup);
        } catch (UniqueConstraintViolationException $refused) {
            // Another deploy set the form up at the same moment: the unique keys decided, and its form is the form.
            $form = Form::query()->withKey($setup->key)->sharedLock()->first() ?? throw $refused;

            return $this->existing($setup->key, $form);
        }
    }

    /**
     * @throws InvalidFormDefinition
     * @throws FormCannotOpen
     * @throws UniqueConstraintViolationException
     */
    private function create(FormSetup $setup): FormSetupResult
    {
        try {
            // One transaction, so a form that cannot open leaves no draft and no note behind.
            return DB::transaction(function () use ($setup): FormSetupResult {
                $form = CreateForm::run($setup->definition, null, $setup->key);
                FormSetupKey::query()->create(['key' => $setup->key, 'form_id' => $form->id]);

                return new FormSetupResult(FormSetupOutcome::Created, $setup->open ? OpenForm::run($form) : $form);
            });
        } catch (InvalidFormDefinition $invalid) {
            throw $invalid->forSetup($setup->key, $setup->definition);
        } catch (FormCannotOpen $refused) {
            throw $refused->forSetup($setup->key);
        }
    }

    /**
     * Notes the key of a form that was there, also once more for a form an editor made again after removing the
     * one the code set up.
     */
    private function existing(string $key, Form $form): FormSetupResult
    {
        FormSetupKey::query()->insertOrIgnore(['key' => $key, 'form_id' => $form->id, 'created_at' => now(), 'updated_at' => now()]);
        FormSetupKey::query()->withKey($key)->removed()->update(['form_id' => $form->id]);

        return new FormSetupResult(FormSetupOutcome::Existing, $form);
    }
}
