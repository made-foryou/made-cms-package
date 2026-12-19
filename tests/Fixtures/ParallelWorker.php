<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures;

/**
 * The worker of `pest --parallel` this process is, so it keeps what it writes apart from the other workers.
 */
final class ParallelWorker
{
    /**
     * The token of this worker, or null when the tests do not run in parallel.
     */
    public static function token(): ?string
    {
        $token = getenv('TEST_TOKEN');

        return is_string($token) && $token !== '' ? $token : null;
    }
}
