<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Data\FormDefinition;
use Made\CmsPackage\Forms\Data\FormKey;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Exceptions\InvalidFormDefinition;
use Made\CmsPackage\Forms\Exceptions\UnknownFormField;
use Made\CmsPackage\Forms\Models\Form;

final class CreateForm
{
    use AsAction;

    /**
     * The key of a form whose name has no letter or digit to make one of.
     */
    private const string FALLBACK_KEY = 'formulier';

    /**
     * How often a new form is tried again after the database refused it, when another form took its key meanwhile.
     */
    private const int ATTEMPTS = 3;

    /**
     * Makes a form as a draft, with its fields in the order of the definition. Its key is made from the name; when
     * another form holds it, the first free one of -2, -3….
     *
     * @param  int|null  $editorId  the editor who makes it; null when the code of the site makes it
     *
     * @throws InvalidFormDefinition
     * @throws UnknownFormField when a field has a key, as a new form has no fields yet
     */
    public function handle(FormDefinition $definition, ?int $editorId = null): Form
    {
        $definition = CheckFormDefinition::run($definition);

        for ($attempt = 1; ; $attempt++) {
            try {
                // Its own transaction: a refusal of the unique key, when another form took it meanwhile, aborts
                // nothing around it on PostgreSQL.
                return DB::transaction(function () use ($definition, $editorId): Form {
                    $form = Form::query()->create([
                        'key' => FormKey::fromText($definition->name, self::FALLBACK_KEY)->firstFree(array_flip(Form::query()->keys())),
                        'name' => $definition->name,
                        'state' => FormState::Draft,
                        'purpose' => $definition->purpose,
                        'mail_to' => $definition->mailTo,
                        'confirms' => $definition->confirms,
                        'after_sending' => $definition->afterSending,
                        'thanks_message' => $definition->thanksMessage,
                        'thanks_link_id' => $definition->thanksLinkId,
                        'created_by' => $editorId,
                        'updated_by' => $editorId,
                    ]);

                    SyncFormFields::run($form, $definition->fields);

                    return $form;
                });
            } catch (UniqueConstraintViolationException $refused) {
                if ($attempt === self::ATTEMPTS) {
                    throw $refused;
                }
            }
        }
    }
}
