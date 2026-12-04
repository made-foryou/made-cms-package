<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips;

use BackedEnum;
use Made\CmsPackage\Content\Strips\Fields\Choice;
use Made\CmsPackage\Content\Strips\Fields\Field;

/**
 * Which fields of a strip, or of one item of a list, the values show: the one rule for a field that shows only for
 * some values of a choice (Field::showWhen()). Checking, storing, rendering and everything that counts the fields of
 * a strip read it here; the side panel mirrors it from describe().
 */
final class ShownFields
{
    /**
     * The keys of the fields these values show, in the order of the fields: a field without a choice always, a field
     * with one while that choice above it is shown and has one of its values (a missing choice by its default, compared
     * as a text). A choice that is hidden hides the fields that show for it.
     *
     * @param  list<Field>  $fields  the fields of a strip, or of the items of a list
     * @param  array<array-key, mixed>  $values  the values of the strip, or of one item
     * @return array<string, true>
     */
    public static function keys(array $fields, array $values): array
    {
        $shown = [];
        $choices = [];

        foreach ($fields as $field) {
            $key = $field->getKey();
            $showWhen = $field->getShowWhen();

            if ($showWhen !== null) {
                $choice = $choices[$showWhen['field']] ?? null;

                if ($choice === null || ! isset($shown[$showWhen['field']])) {
                    continue;
                }

                $value = self::text(array_key_exists($choice->getKey(), $values) ? $values[$choice->getKey()] : $choice->getDefault());

                if ($value === null || ! in_array($value, $showWhen['values'], true)) {
                    continue;
                }
            }

            $shown[$key] = true;

            if ($field instanceof Choice) {
                $choices[$key] = $field;
            }
        }

        return $shown;
    }

    /**
     * The value of a choice as the text of its option, or null for no option at all.
     */
    private static function text(mixed $value): ?string
    {
        return match (true) {
            is_string($value) => $value,
            is_int($value) => (string) $value,
            $value instanceof BackedEnum => (string) $value->value,
            default => null,
        };
    }
}
