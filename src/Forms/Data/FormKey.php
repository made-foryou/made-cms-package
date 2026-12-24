<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Data;

use Illuminate\Support\Str;

/**
 * The key of a form or of a field, made from its name or label: what a site and a submission find it by. Once given
 * it never changes, also when the name does.
 */
final readonly class FormKey
{
    /**
     * The room for a key in cms_forms.key and cms_form_fields.key.
     */
    public const int MAX_LENGTH = 60;

    /**
     * Lower-case letters and digits in words joined by single hyphens, for the address a form is sent to as well.
     */
    public const string PATTERN = '[a-z0-9]+(?:-[a-z0-9]+)*';

    private function __construct(
        public string $base,
    ) {}

    /**
     * The key of a text: its words in lower case, joined by hyphens; the fallback when the text has no letter or
     * digit to make one of.
     */
    public static function fromText(string $text, string $fallback): self
    {
        $slug = Str::slug($text);

        return new self($slug === '' ? $fallback : $slug);
    }

    /**
     * Whether a key the code of a site gives is one the CMS could have made: lower-case letters and digits in words
     * joined by single hyphens, at most MAX_LENGTH characters.
     */
    public static function isValid(string $key): bool
    {
        return strlen($key) <= self::MAX_LENGTH && preg_match('/\A'.self::PATTERN.'\z/', $key) === 1;
    }

    /**
     * The key itself, or the first of -2, -3… that is not taken, each cut short to fit.
     *
     * @param  array<string, mixed>  $taken  the keys that are taken, as keys of the array
     */
    public function firstFree(array $taken): string
    {
        for ($number = 1; ; $number++) {
            $suffix = $number === 1 ? '' : '-'.$number;
            $key = rtrim(substr($this->base, 0, self::MAX_LENGTH - strlen($suffix)), '-').$suffix;

            if (! array_key_exists($key, $taken)) {
                return $key;
            }
        }
    }
}
