<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The one read of the default address of the forms (forms.mail_to), as the site set it: also when no mail can go to
 * it, so made-cms:forms can say so. Who gets a submission is up to FindFormRecipient.
 */
final class FindDefaultFormAddress
{
    use AsAction;

    /**
     * Null when the site set none.
     */
    public function handle(): ?string
    {
        $address = config('made-cms-package.forms.mail_to');
        $address = is_string($address) ? trim($address) : '';

        return $address === '' ? null : $address;
    }
}
