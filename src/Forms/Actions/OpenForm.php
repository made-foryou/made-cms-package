<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Exceptions\FormCannotOpen;
use Made\CmsPackage\Forms\Models\Form;

final class OpenForm
{
    use AsAction;

    /**
     * Opens a draft or a closed form, so it takes submissions. An open form stays as it is, so opening it again is
     * safe.
     *
     * @param  int|null  $editorId  the editor who opens it; null when the code of the site opens it
     *
     * @throws FormCannotOpen with the refusals of ListFormOpenRefusals
     */
    public function handle(Form $form, ?int $editorId = null): Form
    {
        return DB::transaction(function () use ($form, $editorId): Form {
            $locked = Form::query()->whereKey($form->id)->lockForUpdate()->firstOrFail();

            if ($locked->state === FormState::Open) {
                return $locked;
            }

            $refusals = ListFormOpenRefusals::run($locked);

            if ($refusals !== []) {
                throw FormCannotOpen::for($locked->id, $refusals);
            }

            $locked->update(['state' => FormState::Open, 'closed_at' => null, 'updated_by' => $editorId]);

            return $locked;
        });
    }
}
