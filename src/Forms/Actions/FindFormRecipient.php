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
     * The address of the form itself, or else the default address of the site at this moment (forms.mail_to);
     * null when there is neither.
     */
    public function handle(Form $form): ?string
    {
        return $this->addressOrNull($form->mail_to) ?? $this->addressOrNull(config('made-cms-package.forms.mail_to'));
    }

    private function addressOrNull(mixed $address): ?string
    {
        $address = is_string($address) ? trim($address) : '';

        return $address === '' ? null : $address;
    }
}
