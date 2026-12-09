<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

/**
 * Words a screen of the CMS strings together.
 */
final class Words
{
    /**
     * Words as one phrase: "a", "a en b", "a, b en c", with the word that joins the last two ("en", "of").
     *
     * @param  list<string>  $words
     */
    public static function list(array $words, string $joiner): string
    {
        $last = array_pop($words);

        return $words === [] ? (string) $last : implode(', ', $words).' '.$joiner.' '.$last;
    }

    /**
     * Names in a sentence, up to three and the number of the rest: "Hero, Kaarten en Tekst met foto", "Hero, Kaarten,
     * Tekst en 2 andere".
     *
     * @param  list<string>  $names
     */
    public static function few(array $names, string $locale): string
    {
        $shown = array_slice($names, 0, 3);
        $rest = count($names) - count($shown);

        if ($rest > 0) {
            return implode(', ', $shown).' '.trans_choice('made-cms-package::pages.show.list.more', $rest, [], $locale);
        }

        return self::list($shown, (string) __('made-cms-package::pages.show.list.and', [], $locale));
    }
}
