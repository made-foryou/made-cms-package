<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

/**
 * What makes two names one, whatever their capitals: the name in lowercase, hashed, so every database compares it byte
 * for byte, also MySQL, whose collation would take "Café" for "Cafe".
 */
final class CaselessKey
{
    public static function of(string $name): string
    {
        return hash('sha256', mb_strtolower($name));
    }
}
