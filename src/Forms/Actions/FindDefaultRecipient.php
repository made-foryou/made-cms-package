<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Support\MailAddress;

/**
 * The one place that says who gets the submissions of a form without an address of its own. The default address comes
 * straight from the settings of the site: one no mail can go to counts as none, or every mail to it would fail.
 */
final class FindDefaultRecipient
{
    use AsAction;

    /**
     * Null when the site has no default address mail can go to.
     */
    public function handle(): ?string
    {
        $address = FindDefaultFormAddress::run();

        return $address !== null && MailAddress::isValid($address) ? $address : null;
    }
}
