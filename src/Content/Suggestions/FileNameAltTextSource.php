<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Suggestions;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Data\AltTextSuggestion;
use Made\CmsPackage\Content\Enums\SuggestionOrigin;
use Made\CmsPackage\Content\Models\Media;

/**
 * An alt text from the name of the file: its words as a sentence ("teamfoto-merwestad-1" → "Teamfoto merwestad 1."),
 * without what a camera or a phone puts in a name. A name that says nothing of what is on the image (IMG_4821) gives
 * none, so the screen asks the editor to look instead.
 */
final readonly class FileNameAltTextSource implements AltTextSource
{
    /**
     * What cameras, phones and systems put before a number; no word of what is on the image.
     */
    private const array PREFIXES = [
        'dcim', 'dsc', 'dscf', 'dscn', 'gopr', 'image', 'img', 'imag', 'mvimg', 'photo', 'pxl', 'scan',
        'schermafbeelding', 'screenshot', 'wa', 'whatsapp',
    ];

    public function suggest(Media $media): ?AltTextSuggestion
    {
        $words = [];
        $previous = null;

        foreach (explode('-', $media->name) as $token) {
            if (self::keeps($token, $previous)) {
                $words[] = $token;
            }

            $previous = $token;
        }

        $sentence = implode(' ', $words);

        if (preg_match('/\p{L}{3,}/u', $sentence) !== 1) {
            return null;
        }

        return new AltTextSuggestion(Str::ucfirst($sentence).'.', SuggestionOrigin::FileName);
    }

    /**
     * Whether a part of the name is a word of the image: not a prefix of a camera, not a long number (a year stays),
     * not a short number right after another number (the 3 of "2026-3", a series), not a code of letters and digits.
     */
    private static function keeps(string $token, ?string $previous): bool
    {
        if ($token === '' || in_array($token, self::PREFIXES, true)) {
            return false;
        }

        if (ctype_digit($token)) {
            $year = strlen($token) === 4 && (int) $token >= 1900 && (int) $token <= 2099;

            return strlen($token) >= 3 ? $year : ! ($previous !== null && ctype_digit($previous));
        }

        return ! (strlen($token) >= 6 && preg_match('/\d/', $token) === 1 && preg_match('/\p{L}/u', $token) === 1);
    }
}
