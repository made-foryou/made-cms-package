<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Support\Passkeys;

/**
 * The options for the browser to log in with a passkey. They name no passkey: the browser shows those it holds for
 * the site, so the answer is the same for every address. The caller keeps them for the answer, in this browser only.
 */
final class StartPasskeyLogin
{
    use AsAction;

    public function handle(): string
    {
        return Passkeys::requestOptions();
    }
}
