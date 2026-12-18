<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

/**
 * A code in a mail in two halves, like the boxes in the panel: 482 917.
 */
final class CodeHalves
{
    /**
     * @return array{string, string}
     */
    public static function of(string $code): array
    {
        $middle = intdiv(strlen($code), 2);

        return [substr($code, 0, $middle), substr($code, $middle)];
    }
}
