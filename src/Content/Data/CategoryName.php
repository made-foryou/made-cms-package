<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Exceptions\CategoryNameTooLong;
use Made\CmsPackage\Content\Exceptions\InvalidCategoryName;
use Made\CmsPackage\Support\CaselessKey;

/**
 * The name of a category as an editor typed it, its spaces squished: at most 40 letters, the same category in any
 * capitals.
 */
final readonly class CategoryName
{
    public const int MAX_LENGTH = 40;

    private function __construct(public string $value) {}

    /**
     * @throws InvalidCategoryName when nothing but spaces is typed
     * @throws CategoryNameTooLong when the name is longer than MAX_LENGTH
     */
    public static function fromString(string $raw): self
    {
        $name = Str::squish($raw);

        if ($name === '') {
            throw InvalidCategoryName::empty();
        }

        if (mb_strlen($name) > self::MAX_LENGTH) {
            throw CategoryNameTooLong::for($name, self::MAX_LENGTH);
        }

        return new self($name);
    }

    /**
     * What makes two names one category, in any capitals.
     */
    public function key(): string
    {
        return CaselessKey::of($this->value);
    }

    /**
     * The key of the category in an address of the site, made from the name: "Eerste elftal" gives "eerste-elftal".
     * A name of only signs gives "categorie". It never holds an underscore, so it never clashes with a marker for none.
     */
    public function slug(): string
    {
        $slug = Str::slug($this->value);

        return $slug === '' ? 'categorie' : $slug;
    }
}
