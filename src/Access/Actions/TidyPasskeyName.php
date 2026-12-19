<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The one rule for the name of a passkey: without the spaces around it and at most as long as its column.
 */
final class TidyPasskeyName
{
    use AsAction;

    public const int MAX_LENGTH = 60;

    public function handle(string $name): string
    {
        return mb_substr(trim($name), 0, self::MAX_LENGTH);
    }
}
