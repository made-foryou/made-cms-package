<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use InvalidArgumentException;

/**
 * The ids of a form in a page: what a label and an answer point at. The same form may stand in a page twice, each at a
 * place of its own, so no id is there twice. A key never holds a double hyphen or an underscore, so no two of these can
 * be the same.
 */
final readonly class FormAnchor
{
    private const string PLACE = '/^[A-Za-z0-9-]{1,64}$/D';

    /**
     * @param  string|null  $place  which of the places of the form in the page; null for the only one
     */
    public function __construct(
        public string $key,
        public ?string $place = null,
    ) {
        if ($place !== null && ! self::isPlace($place)) {
            throw new InvalidArgumentException("The place [{$place}] of the form [{$key}] can hold only letters, digits and hyphens, at most 64.");
        }
    }

    public static function isPlace(string $place): bool
    {
        return preg_match(self::PLACE, $place) === 1;
    }

    /**
     * The form itself, or what stands in its place.
     */
    public function form(): string
    {
        return 'made-cms-form-'.$this->name();
    }

    /**
     * An input of a field: the input itself (the first of its options), or a part of it, such as "other".
     */
    public function field(string $field, ?string $part = null): string
    {
        return 'made-cms-field-'.$this->name().'--'.$field.($part === null ? '' : '_'.$part);
    }

    private function name(): string
    {
        return $this->key.($this->place === null ? '' : '--'.$this->place);
    }
}
