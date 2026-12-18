<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\RecoveryCodes;

/**
 * Makes the recovery codes an editor saves for a lost phone, as many as `two_factor.recovery_codes`. Only their hashes
 * are stored (`MakeRecoveryCodes::make()->hashes()`); the codes themselves are shown once.
 */
final class MakeRecoveryCodes
{
    use AsAction;

    public function handle(): RecoveryCodes
    {
        $codes = [];

        for ($i = 0; $i < config()->integer('made-cms-package.two_factor.recovery_codes'); $i++) {
            $codes[] = Str::lower(Str::random(10)).'-'.Str::lower(Str::random(10));
        }

        return new RecoveryCodes($codes);
    }

    /**
     * @return list<string>
     */
    public function hashes(RecoveryCodes $codes): array
    {
        return array_map(fn (string $code): string => hash('sha256', $code), $codes->codes);
    }
}
