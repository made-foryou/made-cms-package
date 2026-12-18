<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use PragmaRX\Google2FA\Google2FA;
use Throwable;

/**
 * Reads a code from an authenticator app against a secret: the time step it belongs to, within the configured window
 * and after the last one used, or null when it does not match. The one place that knows what a valid code is.
 */
final class MatchTwoFactorCode
{
    use AsAction;

    public function __construct(
        private readonly Google2FA $google2fa,
    ) {}

    public function handle(string $secret, string $code, int $afterTimestep = 0): ?int
    {
        if (preg_match('/^\d{6}$/', $code) !== 1) {
            return null;
        }

        try {
            $timestep = $this->google2fa->verifyKeyNewer(
                $secret,
                $code,
                $afterTimestep,
                config()->integer('made-cms-package.two_factor.window'),
            );
        } catch (Throwable) {
            return null;
        }

        return is_int($timestep) ? $timestep : null;
    }
}
