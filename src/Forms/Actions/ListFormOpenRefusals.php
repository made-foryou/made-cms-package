<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\OpenFormRefusal;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormField;

/**
 * The one rule whether a form can open: an open form takes a submission and knows where it goes and what the visitor
 * sees next.
 */
final class ListFormOpenRefusals
{
    use AsAction;

    /**
     * @return list<OpenFormRefusal> empty when the form can open
     */
    public function handle(Form $form): array
    {
        $refusals = [];

        if (! FormField::query()->ofForm($form->id)->current()->exists()) {
            $refusals[] = OpenFormRefusal::NoFields;
        }

        if (FindFormRecipient::run($form) === null) {
            $refusals[] = OpenFormRefusal::NoAddress;
        }

        if ($form->after_sending === AfterSending::Page && $form->thanks_link_id === null) {
            $refusals[] = OpenFormRefusal::NoThanksPage;
        }

        return $refusals;
    }
}
