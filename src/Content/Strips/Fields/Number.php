<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips\Fields;

use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\MediaFiles;

/**
 * A whole number, such as a number of members, a year or a jersey number; the site gets it as an int, or null when
 * there is none.
 *
 * A prefix and a suffix ("ca.", "leden") stand next to the input in the side panel and in the lists of the CMS; the
 * site prints its own. A field that held text before reads a text that is exactly a whole number as that number
 * (" 060 " is 60) and any other text as no number, so a required field asks for it again when the page is published.
 */
final class Number extends Field
{
    private ?int $min = null;

    private ?int $max = null;

    private ?string $prefix = null;

    private ?string $suffix = null;

    public static function make(string $key): self
    {
        return new self($key);
    }

    /**
     * The lowest number an editor may give.
     */
    public function min(int $min): self
    {
        $field = clone $this;
        $field->min = $min;

        return $field;
    }

    /**
     * The highest number an editor may give.
     */
    public function max(int $max): self
    {
        $field = clone $this;
        $field->max = $max;

        return $field;
    }

    /**
     * The unit before the number, such as "ca.".
     */
    public function prefix(string $prefix): self
    {
        $field = clone $this;
        $field->prefix = $prefix;

        return $field;
    }

    /**
     * The unit after the number, such as "leden".
     */
    public function suffix(string $suffix): self
    {
        $field = clone $this;
        $field->suffix = $suffix;

        return $field;
    }

    /**
     * The default as a whole number, also when it is given as a text, so a new strip and a new item get it as stored.
     */
    public function getDefault(): mixed
    {
        return self::whole($this->default);
    }

    /**
     * Whether an editor could give the default: there is none, or it is a whole number within the limits.
     */
    public function hasValidDefault(): bool
    {
        if ($this->default === null) {
            return true;
        }

        $number = self::whole($this->default);

        return $number !== null && ($this->min === null || $number >= $this->min) && ($this->max === null || $number <= $this->max);
    }

    public function getMin(): ?int
    {
        return $this->min;
    }

    public function getMax(): ?int
    {
        return $this->max;
    }

    public function type(): string
    {
        return 'number';
    }

    public function rules(string $path): array
    {
        return [$path => [
            $this->presence(),
            'integer',
            ...($this->min === null ? [] : ['min:'.$this->min]),
            ...($this->max === null ? [] : ['max:'.$this->max]),
        ]];
    }

    public function normalize(mixed $value): ?int
    {
        return self::whole($value);
    }

    public function render(mixed $value, ?MediaFiles $media = null, ?LinkDestinations $links = null): ?int
    {
        return self::whole($value);
    }

    /**
     * The number with its units, without separating the thousands: a year stays 2026.
     */
    public function summary(mixed $value): ?string
    {
        $number = self::whole($value);

        if ($number === null) {
            return null;
        }

        return implode(' ', array_filter(
            [$this->prefix, (string) $number, $this->suffix],
            static fn (?string $part): bool => $part !== null && $part !== '',
        ));
    }

    /**
     * The whole number a value holds: an int, a fraction without a rest, or a text that is exactly a whole number with
     * at most spaces around it and a sign before it. Null for anything else, also for a number too big for an int.
     */
    private static function whole(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            return is_finite($value) && floor($value) === $value && abs($value) < PHP_INT_MAX ? (int) $value : null;
        }

        if (! is_string($value) || preg_match('/^\s*([+-]?)0*(\d+)\s*$/', $value, $parts) !== 1) {
            return null;
        }

        $number = filter_var($parts[1].$parts[2], FILTER_VALIDATE_INT);

        return is_int($number) ? $number : null;
    }

    protected function details(): array
    {
        return ['min' => $this->min, 'max' => $this->max, 'prefix' => $this->prefix, 'suffix' => $this->suffix];
    }
}
