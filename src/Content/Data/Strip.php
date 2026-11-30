<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * One strip on a page: an instance of a strip type with the values an editor filled in.
 *
 * The id stays the same for the life of the strip, also when it moves or is published.
 *
 * @phpstan-type StoredStrip array{id: string, type: string, visible: bool, values: array<string, mixed>}
 */
final readonly class Strip
{
    /**
     * @param  string  $type  the key of the strip type; it may no longer be in the catalogue
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public string $id,
        public string $type,
        public bool $visible,
        public array $values,
    ) {}

    /**
     * @param  array<mixed>  $stored  a strip as it is stored in cms_pages
     */
    public static function fromArray(array $stored): self
    {
        $values = $stored['values'] ?? [];

        /** @var array<string, mixed> $values */
        $values = is_array($values) ? $values : [];

        return new self(
            id: is_scalar($stored['id'] ?? null) ? (string) $stored['id'] : '',
            type: is_scalar($stored['type'] ?? null) ? (string) $stored['type'] : '',
            visible: (bool) ($stored['visible'] ?? true),
            values: $values,
        );
    }

    /**
     * @return StoredStrip
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'visible' => $this->visible,
            'values' => $this->values,
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function withValues(array $values): self
    {
        return new self($this->id, $this->type, $this->visible, $values);
    }

    public function withVisibility(bool $visible): self
    {
        return new self($this->id, $this->type, $visible, $this->values);
    }

    public function withId(string $id): self
    {
        return new self($id, $this->type, $this->visible, $this->values);
    }

    /**
     * The value at the path of a place ("foto", "kaarten.{id}.gaat_naar"): a field by its key, an item of a list by
     * its id, or by its position when no item has that id (an item stored without one). It reads the places of a
     * strip whose type left the catalogue, which no field can say any more.
     */
    public function valueAt(string $path): mixed
    {
        $value = $this->values;

        foreach (explode('.', $path) as $segment) {
            if (! is_array($value)) {
                return null;
            }

            if (array_is_list($value)) {
                $item = array_find($value, static fn (mixed $item): bool => is_array($item) && ($item['id'] ?? null) === $segment);
                $value = $item ?? (ctype_digit($segment) ? $value[(int) $segment] ?? null : null);
            } else {
                $value = $value[$segment] ?? null;
            }
        }

        return $value;
    }
}
