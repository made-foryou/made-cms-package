<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Exceptions\InvalidTagName;
use Made\CmsPackage\Content\Exceptions\TagNameTooLong;

/**
 * The name of a tag as an editor typed it, its spaces squished: at most 40 letters, the same tag in any capitals.
 */
final readonly class TagName
{
    public const int MAX_LENGTH = 40;

    private function __construct(public string $value) {}

    /**
     * @throws InvalidTagName when nothing but spaces is typed
     * @throws TagNameTooLong when the name is longer than MAX_LENGTH
     */
    public static function fromString(string $raw): self
    {
        $name = Str::squish($raw);

        if ($name === '') {
            throw InvalidTagName::empty();
        }

        if (mb_strlen($name) > self::MAX_LENGTH) {
            throw TagNameTooLong::for($name, self::MAX_LENGTH);
        }

        return new self($name);
    }

    /**
     * What makes two names one tag: the name in lowercase, hashed, so every database compares it byte for byte.
     */
    public function key(): string
    {
        return hash('sha256', mb_strtolower($this->value));
    }
}
