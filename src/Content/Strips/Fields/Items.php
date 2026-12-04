<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips\Fields;

use Closure;
use Illuminate\Support\Str;
use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\MediaFiles;
use Made\CmsPackage\Content\Strips\ShownFields;

/**
 * A list of items that all have the same fields, such as buttons, cards or opening hours.
 *
 * The editor adds, removes and orders the items; required() asks for at least one.
 * Every stored item has an id of its own (a uuid) that stays the same when the list changes.
 */
final class Items extends Field
{
    /**
     * @var list<Field>
     */
    private array $fields = [];

    private ?int $min = null;

    private ?int $max = null;

    private ?string $itemLabel = null;

    protected mixed $default = [];

    /**
     * @param  list<Field>  $fields
     */
    public static function make(string $key, array $fields): self
    {
        $field = new self($key);
        $field->fields = $fields;

        return $field;
    }

    public function type(): string
    {
        return 'items';
    }

    public function min(int $min): self
    {
        $field = clone $this;
        $field->min = $min;

        return $field;
    }

    public function max(int $max): self
    {
        $field = clone $this;
        $field->max = $max;

        return $field;
    }

    /**
     * The name of one item, as in "Knop toevoegen".
     */
    public function itemLabel(string $label): self
    {
        $field = clone $this;
        $field->itemLabel = $label;

        return $field;
    }

    /**
     * @return list<Field>
     */
    public function getFields(): array
    {
        return $this->fields;
    }

    public function getMin(): ?int
    {
        return $this->min;
    }

    public function getMax(): ?int
    {
        return $this->max;
    }

    public function getItemLabel(): string
    {
        return $this->itemLabel ?? 'Item';
    }

    protected function details(): array
    {
        return [
            'min' => $this->min,
            'max' => $this->max,
            'item_label' => $this->getItemLabel(),
            'fields' => array_map(static fn (Field $field): array => $field->describe(), $this->fields),
        ];
    }

    /**
     * The titles of the items, in order: per item the first of its fields with text.
     */
    public function summary(mixed $value): ?string
    {
        if (! is_array($value)) {
            return null;
        }

        $titles = array_values(array_filter(array_map(
            fn (mixed $item): ?string => is_array($item) ? $this->itemSummary($item) : null,
            $value,
        ), static fn (?string $title): bool => $title !== null));

        return $titles === [] ? null : implode(', ', $titles);
    }

    public function rules(string $path): array
    {
        $rules = $this->listRules($path);

        foreach ($this->fields as $field) {
            $rules = [...$rules, ...$field->rules("{$path}.*.{$field->getKey()}")];
        }

        return $rules;
    }

    /**
     * The rules of the list and, per item by its position, of the fields that item shows (ShownFields), so a field an
     * item hides is not checked. A value that is no list gets the rules of every field: the list refuses it anyway.
     */
    public function rulesFor(string $path, mixed $value): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            return $this->rules($path);
        }

        $rules = $this->listRules($path);

        foreach ($value as $position => $item) {
            $shown = ShownFields::keys($this->fields, is_array($item) ? $item : []);

            foreach ($this->fields as $field) {
                if (isset($shown[$field->getKey()])) {
                    $rules = [...$rules, ...$field->rules("{$path}.{$position}.{$field->getKey()}")];
                }
            }
        }

        return $rules;
    }

    public function attributes(string $path): array
    {
        $attributes = [$path => $this->getLabel(), "{$path}.*" => $this->getItemLabel()];

        foreach ($this->fields as $field) {
            $attributes = [...$attributes, ...$field->attributes("{$path}.*.{$field->getKey()}")];
        }

        return $attributes;
    }

    /**
     * Every item with an id first: the id it has, or a new one when it has none or shares it with an item above.
     */
    public function normalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $seen = [];

        return array_map(function (mixed $item) use (&$seen): mixed {
            if (! is_array($item)) {
                return $item;
            }

            $id = $item['id'] ?? null;

            if (! is_string($id) || $id === '' || isset($seen[$id])) {
                $id = (string) Str::uuid();
            }

            $seen[$id] = true;
            unset($item['id']);
            $shown = ShownFields::keys($this->fields, $item);

            foreach ($this->fields as $field) {
                $key = $field->getKey();

                if (array_key_exists($key, $item)) {
                    $item[$key] = $field->normalize(isset($shown[$key]) ? $item[$key] : $field->getDefault());
                }
            }

            return ['id' => $id, ...$item];
        }, $value);
    }

    /**
     * The list the editor sends is the list: its order, its items, nothing more.
     *
     * An item with the id of a stored item keeps the fields it leaves out; an item without an id,
     * with an unknown id or with an id an item above already took is new and gets its id when it is stored.
     */
    public function merge(mixed $stored, mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $keys = array_flip($this->keys());
        $known = [];

        foreach (is_array($stored) ? $stored : [] as $item) {
            if (is_array($item) && is_string($item['id'] ?? null)) {
                $known[$item['id']] = array_intersect_key($item, $keys);
            }
        }

        return array_map(static function (mixed $item) use (&$known): mixed {
            if (! is_array($item)) {
                return $item;
            }

            $id = $item['id'] ?? null;
            unset($item['id']);

            if (! is_string($id) || ! isset($known[$id])) {
                return $item;
            }

            $merged = ['id' => $id, ...$known[$id], ...$item];
            unset($known[$id]);

            return $merged;
        }, $value);
    }

    /**
     * Every item with the levels of the stored item of the same id; an item without a known id is new, so its
     * headings get their default level.
     */
    public function keepLevel(mixed $stored, mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $known = [];

        foreach (is_array($stored) ? $stored : [] as $item) {
            if (is_array($item) && is_string($item['id'] ?? null)) {
                $known[$item['id']] = $item;
            }
        }

        return array_map(function (mixed $item) use ($known): mixed {
            if (! is_array($item)) {
                return $item;
            }

            $id = $item['id'] ?? null;
            $storedItem = is_string($id) ? ($known[$id] ?? []) : [];

            foreach ($this->fields as $field) {
                $key = $field->getKey();

                if (array_key_exists($key, $item)) {
                    $item[$key] = $field->keepLevel($storedItem[$key] ?? null, $item[$key]);
                }
            }

            return $item;
        }, $value);
    }

    /**
     * Every item with the fields its choice hides (ShownFields) empty, also one with a default, so a visitor and
     * everything that counts the fields of a strip never reads them. What is no item stays as it is.
     */
    public function shown(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        return array_map(function (mixed $item): mixed {
            if (! is_array($item)) {
                return $item;
            }

            $shown = ShownFields::keys($this->fields, $item);

            foreach ($this->fields as $field) {
                if (! isset($shown[$field->getKey()])) {
                    $item[$field->getKey()] = null;
                }
            }

            return $item;
        }, $value);
    }

    /**
     * Always a list: every item with its id (null for an item stored without one) and every field rendered,
     * a missing one from its default.
     *
     * @return list<array<string, mixed>>
     */
    public function render(mixed $value, ?MediaFiles $media = null, ?LinkDestinations $links = null): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = [];

        foreach ($value as $item) {
            if (! is_array($item)) {
                continue;
            }

            $rendered = ['id' => is_string($item['id'] ?? null) ? $item['id'] : null];

            foreach ($this->fields as $field) {
                $key = $field->getKey();
                $rendered[$key] = $field->render(array_key_exists($key, $item) ? $item[$key] : $field->getDefault(), $media, $links);
            }

            $items[] = $rendered;
        }

        return $items;
    }

    /**
     * The levels of the headings of every item in order, a missing field from its default, as render() gives them.
     */
    public function headingLevels(mixed $value): array
    {
        $levels = [];

        foreach (is_array($value) ? $value : [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            foreach ($this->fields as $field) {
                $key = $field->getKey();
                $levels = [...$levels, ...$field->headingLevels(array_key_exists($key, $item) ? $item[$key] : $field->getDefault())];
            }
        }

        return $levels;
    }

    /**
     * The files of every item, in order, by the id of the item: "kaarten.{id}.foto". An item without an id that fits
     * in a path (stored without the Actions) goes by its position in the list.
     */
    public function places(mixed $value, string $path): array
    {
        $places = [];

        foreach (is_array($value) ? $value : [] as $position => $item) {
            if (! is_array($item)) {
                continue;
            }

            $segment = self::segment($item, $position);

            foreach ($this->fields as $field) {
                $key = $field->getKey();
                $places = [...$places, ...$field->places($item[$key] ?? null, "{$path}.{$segment}.{$key}")];
            }
        }

        return $places;
    }

    /**
     * The links of every item, in order, by the id of the item ("kaarten.{id}.gaat_naar"), with the summary of the item
     * as the text of a link field in it, else the summary around the list.
     */
    public function linkPlaces(mixed $value, string $path, ?string $summary): array
    {
        $places = [];

        foreach (is_array($value) ? $value : [] as $position => $item) {
            if (! is_array($item)) {
                continue;
            }

            $segment = self::segment($item, $position);
            $around = $this->itemSummary($item) ?? $summary;

            foreach ($this->fields as $field) {
                $key = $field->getKey();
                $places = [...$places, ...$field->linkPlaces($item[$key] ?? null, "{$path}.{$segment}.{$key}", $around)];
            }
        }

        return $places;
    }

    public function mapLinks(mixed $value, Closure $map): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        return array_map(function (mixed $item) use ($map): mixed {
            foreach (is_array($item) ? $this->fields : [] as $field) {
                if (array_key_exists($field->getKey(), $item)) {
                    $item[$field->getKey()] = $field->mapLinks($item[$field->getKey()], $map);
                }
            }

            return $item;
        }, $value);
    }

    /**
     * An item by its label and its number in the list ("Foto 3" for the third item), then the labels of the field in
     * it. Null when the list does not hold the item.
     */
    public function placeLabels(array $rest, mixed $value): ?array
    {
        $segment = $rest[0] ?? null;
        $key = $rest[1] ?? null;

        if ($segment === null || $key === null) {
            return null;
        }

        $number = 0;

        foreach (is_array($value) ? $value : [] as $position => $item) {
            $number++;

            if (! is_array($item) || self::segment($item, $position) !== $segment) {
                continue;
            }

            foreach ($this->fields as $field) {
                if ($field->getKey() === $key) {
                    $labels = $field->placeLabels(array_slice($rest, 2), $item[$key] ?? null);

                    return $labels === null ? null : [$this->getItemLabel().' '.$number, ...$labels];
                }
            }

            return null;
        }

        return null;
    }

    /**
     * The text of the item the place is in: of an item deeper in it first, else its running text, else the first of
     * its fields with text ("Clubavond in de kantine" for the photo of that item of a gallery). Null when the list
     * does not hold the item or the item holds no text.
     */
    public function textAround(array $rest, mixed $value): ?string
    {
        $segment = $rest[0] ?? null;
        $key = $rest[1] ?? null;

        foreach (is_array($value) ? $value : [] as $position => $item) {
            if ($segment === null || ! is_array($item) || self::segment($item, $position) !== $segment) {
                continue;
            }

            foreach ($this->fields as $field) {
                $deeper = $field->getKey() === $key ? $field->textAround(array_slice($rest, 2), $item[$key] ?? null) : null;

                if ($deeper !== null) {
                    return $deeper;
                }
            }

            foreach ($this->fields as $field) {
                $prose = $field->prose($item[$field->getKey()] ?? null);

                if ($prose !== null) {
                    return $prose;
                }
            }

            foreach ($this->fields as $field) {
                $summary = $field->summary($item[$field->getKey()] ?? null);

                if ($summary !== null) {
                    return $summary;
                }
            }

            return null;
        }

        return null;
    }

    /**
     * An item in a few words: the first field with text in it, in the order of the definition.
     *
     * @param  array<mixed>  $item
     */
    private function itemSummary(array $item): ?string
    {
        foreach ($this->fields as $field) {
            $title = $field->summary($item[$field->getKey()] ?? null);

            if ($title !== null) {
                return $title;
            }
        }

        return null;
    }

    /**
     * The step of an item in the path of a place: its id, or its position when it has no id that fits in a path.
     *
     * @param  array<mixed>  $item
     */
    private static function segment(array $item, int|string $position): string
    {
        $id = $item['id'] ?? null;

        return is_string($id) && $id !== '' && ! str_contains($id, '.') ? $id : (string) $position;
    }

    /**
     * The rules of the list itself and of the shape of its items, before the fields in them.
     *
     * @return array<string, list<mixed>>
     */
    private function listRules(string $path): array
    {
        $list = [$this->presence(), 'array', 'list'];

        if ($this->min !== null) {
            $list[] = 'min:'.$this->min;
        }

        if ($this->max !== null) {
            $list[] = 'max:'.$this->max;
        }

        $keys = ['id', ...$this->keys()];

        return [$path => $list, "{$path}.*" => ['array:'.implode(',', $keys)], "{$path}.*.id" => ['nullable', 'uuid']];
    }

    /**
     * @return list<string>
     */
    private function keys(): array
    {
        return array_map(static fn (Field $field): string => $field->getKey(), $this->fields);
    }
}
