<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Support\MailAddress;

/**
 * The one place that says who gets a submission of a form; nothing reads mail_to or the default address itself.
 */
final class FindFormRecipient
{
    use AsAction;

    /**
     * The address of the form itself, or else the default address of the site at this moment; null when there is
     * neither. The address of a form was checked when it was saved, the default address comes straight from the
     * settings of the site: one no mail can go to counts as none, or every mail to it would fail.
     */
    public function handle(Form $form): ?string
    {
        $own = trim($form->mail_to ?? '');

        if ($own !== '') {
            return $own;
        }

        $default = FindDefaultFormAddress::run();

        return $default !== null && MailAddress::isValid($default) ? $default : null;
    }
}
