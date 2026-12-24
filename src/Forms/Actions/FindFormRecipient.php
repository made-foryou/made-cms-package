<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Models\Form;

/**
 * The one place that says who gets a submission of a form; nothing reads mail_to or the default address itself.
 */
final class FindFormRecipient
{
    use AsAction;

    /**
     * The address of the form itself, which was checked when it was saved, or else the default address of the site at
     * this moment; null when there is neither.
     */
    public function handle(Form $form): ?string
    {
        $own = trim($form->mail_to ?? '');

        return $own !== '' ? $own : FindDefaultRecipient::run();
    }
}
