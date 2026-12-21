<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\FormDefinition;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Exceptions\FormCannotOpen;
use Made\CmsPackage\Forms\Exceptions\InvalidFormDefinition;
use Made\CmsPackage\Forms\Exceptions\UnknownFormField;
use Made\CmsPackage\Forms\Models\Form;

final class ChangeForm
{
    use AsAction;

    /**
     * Gives a form the name, settings and fields of the definition; its key stays. Visitors of an open form see the
     * change at once, as a form has no draft next to what is open, so an open form must still be able to open after.
     *
     * @param  int|null  $editorId  the editor who changes it; null when the code of the site changes it
     *
     * @throws InvalidFormDefinition
     * @throws UnknownFormField for a key the form does not have, or has only for a field it removed
     * @throws FormCannotOpen when the change would leave an open form unable to open
     */
    public function handle(Form $form, FormDefinition $definition, ?int $editorId = null): Form
    {
        $definition = CheckFormDefinition::run($definition);

        return DB::transaction(function () use ($form, $definition, $editorId): Form {
            $locked = Form::query()->whereKey($form->id)->lockForUpdate()->firstOrFail();

            $locked->fill([
                'name' => $definition->name,
                'purpose' => $definition->purpose,
                'mail_to' => $definition->mailTo,
                'confirms' => $definition->confirms,
                'after_sending' => $definition->afterSending,
                'thanks_message' => $definition->thanksMessage,
                'thanks_link_id' => $definition->thanksLinkId,
                'updated_by' => $editorId,
            ])->touch();

            SyncFormFields::run($locked, $definition->fields);

            $refusals = $locked->state === FormState::Open ? ListFormOpenRefusals::run($locked) : [];

            if ($refusals !== []) {
                throw FormCannotOpen::for($locked->id, $refusals);
            }

            return $locked;
        });
    }
}
