<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

/**
 * A text as someone typed it in a field of a browser.
 */
final class TypedText
{
    /**
     * Without white space around it, null when nothing is left. A browser counts a line break as one character for the
     * maxlength of a field and sends it as two (\r\n), so every line ends in one newline before anything counts.
     */
    public static function tidy(string $typed): ?string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $typed));

        return $text === '' ? null : $text;
    }
}
