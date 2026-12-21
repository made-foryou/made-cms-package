<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Exceptions\FormNotOpen;
use Made\CmsPackage\Forms\Models\Form;

final class CloseForm
{
    use AsAction;

    /**
     * Closes an open form, so it takes no more submissions, and keeps when. A closed form stays as it is, with the
     * moment it closed, so closing it again is safe.
     *
     * @param  int|null  $editorId  the editor who closes it; null when the code of the site closes it
     *
     * @throws FormNotOpen for a draft
     */
    public function handle(Form $form, ?int $editorId = null): Form
    {
        return DB::transaction(function () use ($form, $editorId): Form {
            $locked = Form::query()->whereKey($form->id)->lockForUpdate()->firstOrFail();

            if ($locked->state === FormState::Closed) {
                return $locked;
            }

            if ($locked->state === FormState::Draft) {
                throw FormNotOpen::for($locked->id);
            }

            $locked->update(['state' => FormState::Closed, 'closed_at' => now(), 'updated_by' => $editorId]);

            return $locked;
        });
    }
}
