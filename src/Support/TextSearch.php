<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

/**
 * The one rule of a search on text in the CMS: an empty search finds everything, any other finds a text that holds it,
 * whatever the capitals. A text that is not there (null) holds nothing.
 */
final class TextSearch
{
    public static function finds(string $search, ?string ...$texts): bool
    {
        if ($search === '') {
            return true;
        }

        foreach ($texts as $text) {
            if ($text !== null && mb_stripos($text, $search) !== false) {
                return true;
            }
        }

        return false;
    }
}
