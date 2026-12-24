<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use BackedEnum;
use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Data\FieldParts;
use Made\CmsPackage\Forms\Data\TypedAnswer;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Exceptions\InvalidAnswer;
use Made\CmsPackage\Forms\Exceptions\InvalidFormDefinition;

/**
 * What one kind of field allows: the one place for its settings. One final class per kind, found through
 * FieldKind::rules(); they describe and check, and never write.
 */
abstract class KindRules
{
    /**
     * The most options a choice, choices or select holds.
     */
    public const int OPTIONS_MAX = 100;

    public const int OPTION_MAX_LENGTH = 255;

    /**
     * The longest example in an empty field, or text in a select while nothing is chosen.
     */
    public const int PLACEHOLDER_MAX_LENGTH = 100;

    /**
     * Returns the settings complete and tidied: every setting of the kind, with its default when it is left out.
     *
     * @param  array<string, mixed>  $settings
     * @param  string  $path  where the settings are in the definition (fields.2.settings), to say where a refusal is
     * @return array<string, mixed>
     *
     * @throws InvalidFormDefinition at the first setting it cannot take
     */
    abstract public function tidy(array $settings, string $path): array;

    /**
     * What a field of this kind keeps of what a visitor sent: the answer tidied, or null when the visitor gave none.
     * Something of another shape than the kind takes, such as a list for a text, counts as none.
     *
     * @param  array<string, mixed>  $settings  the settings of the field, as tidy() gave them
     *
     * @throws InvalidAnswer when the field refuses it
     */
    final public function check(mixed $sent, array $settings, bool $required, CarbonImmutable $today): mixed
    {
        $answer = $this->answer($sent, $settings, $today);

        if ($answer === null && $required) {
            throw $this->missing($settings);
        }

        return $answer;
    }

    /**
     * @param  array<string, mixed>  $settings
     *
     * @throws InvalidAnswer
     */
    abstract protected function answer(mixed $sent, array $settings, CarbonImmutable $today): mixed;

    /**
     * What a visitor may read under a field of this kind with these settings: the refusal of an empty required field
     * first, then each check the settings switch on. A limit the field always has, such as the most characters of a
     * short text, is only in it when the editor set one of its own: the browser keeps a visitor within the other.
     *
     * @param  array<string, mixed>  $settings
     * @return list<AnswerRefusal>
     */
    final public function possibleRefusals(array $settings, bool $required): array
    {
        $refusals = $required ? [$this->missing($settings)->refusal] : [];

        foreach ($this->checks($settings) as $check) {
            $known = array_any($refusals, fn (AnswerRefusal $refusal): bool => $refusal->error === $check->error && $refusal->parameters === $check->parameters);

            if (! $known) {
                $refusals[] = $check;
            }
        }

        return $refusals;
    }

    /**
     * How an answer of this kind reads as one text, in the language of the moment, such as in the mail of a
     * submission: null for a field left empty, or for an answer of another shape than the kind keeps.
     *
     * @param  array<string, mixed>  $settings  the settings of the field, as tidy() gave them
     */
    final public function text(mixed $answer, array $settings): ?string
    {
        return $this->answerText($answer, $settings);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected function answerText(mixed $answer, array $settings): ?string
    {
        return is_string($answer) && $answer !== '' ? $answer : null;
    }

    /**
     * The attributes a browser needs to mirror a field of this kind with these settings: its type, the keyboard and
     * what it fills in, and its limits. They help a visitor along; the field itself checks the answer again.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, string|int|true>
     */
    final public function inputAttributes(array $settings, bool $required, CarbonImmutable $today): array
    {
        $attributes = $this->attributes($settings, $today);

        return $required && $this->requiredInBrowser() ? [...$attributes, 'required' => true] : $attributes;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, string|int>
     */
    protected function attributes(array $settings, CarbonImmutable $today): array
    {
        return [];
    }

    /**
     * Whether the browser may know the field is required. Not for a kind whose every input would then be required
     * by itself, such as the boxes of choices.
     */
    protected function requiredInBrowser(): bool
    {
        return true;
    }

    /**
     * What a field of this kind shows besides its input, such as its options or the word after a number.
     *
     * @param  array<string, mixed>  $settings  the settings of the field, as tidy() gave them
     */
    public function parts(array $settings): FieldParts
    {
        return new FieldParts;
    }

    /**
     * What a visitor typed or chose, as it goes back into the field: read from the shape the kind takes, whether or
     * not the field takes the answer. Something of another shape reads as nothing.
     */
    public function typed(mixed $sent): TypedAnswer
    {
        return new TypedAnswer(text: $this->sentText($sent));
    }

    /**
     * The refusals the settings of a field of this kind switch on, besides the one of an empty required field.
     *
     * @param  array<string, mixed>  $settings
     * @return list<AnswerRefusal>
     */
    protected function checks(array $settings): array
    {
        return [];
    }

    /**
     * Why a required field of this kind refuses to stay empty.
     *
     * @param  array<string, mixed>  $settings
     */
    protected function missing(array $settings): InvalidAnswer
    {
        return InvalidAnswer::because(AnswerError::Empty);
    }

    /**
     * What a visitor sent as one line: without the spaces around it, and every run of white space as one space.
     */
    protected function sentLine(mixed $sent): ?string
    {
        $text = $this->sentText($sent);

        return $text === null ? null : (string) preg_replace('/\s+/u', ' ', $text);
    }

    /**
     * What a visitor sent as text, its lines ending in a newline, without white space around it.
     */
    protected function sentText(mixed $sent): ?string
    {
        if (is_int($sent) || is_float($sent)) {
            $sent = (string) $sent;
        }

        if (! is_string($sent) || ! mb_check_encoding($sent, 'UTF-8')) {
            return null;
        }

        $text = trim(str_replace(["\r\n", "\r"], "\n", $sent));

        return $text === '' ? null : $text;
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected function intSetting(array $settings, string $name): ?int
    {
        return is_int($settings[$name] ?? null) ? $settings[$name] : null;
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected function numberSetting(array $settings, string $name): int|float|null
    {
        $value = $settings[$name] ?? null;

        return is_int($value) || is_float($value) ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected function boolSetting(array $settings, string $name, bool $default): bool
    {
        return is_bool($settings[$name] ?? null) ? $settings[$name] : $default;
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected function stringSetting(array $settings, string $name): ?string
    {
        return is_string($settings[$name] ?? null) ? $settings[$name] : null;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return list<string>
     */
    protected function optionsSetting(array $settings): array
    {
        $options = $settings['options'] ?? [];

        return is_array($options) ? array_values(array_filter($options, is_string(...))) : [];
    }

    /**
     * @param  array<string, int|float|string>  $parameters
     */
    protected function refuseAnswer(AnswerError $error, array $parameters = []): never
    {
        throw InvalidAnswer::because($error, $parameters);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  list<string>  $known
     */
    protected function refuseUnknown(array $settings, array $known, string $path): void
    {
        foreach (array_keys($settings) as $name) {
            if (! in_array($name, $known, true)) {
                $this->refuse("{$path}.{$name}", FormDefinitionError::SettingUnknown);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected function tidyBool(array $settings, string $name, bool $default, string $path): bool
    {
        $value = $settings[$name] ?? $default;

        if (! is_bool($value)) {
            $this->refuse("{$path}.{$name}", FormDefinitionError::SettingInvalid);
        }

        return $value;
    }

    /**
     * The value of a case of the enum, given as the case or its value; the default when it is left out or empty.
     *
     * @template T of BackedEnum
     *
     * @param  array<string, mixed>  $settings
     * @param  class-string<T>  $enum
     * @param  T|null  $default
     */
    protected function tidyCase(array $settings, string $name, string $enum, ?BackedEnum $default, string $path): ?string
    {
        $value = $settings[$name] ?? null;

        if ($value === null || $value === '') {
            return $default === null ? null : (string) $default->value;
        }

        if ($value instanceof $enum) {
            return (string) $value->value;
        }

        $case = is_string($value) ? $enum::tryFrom($value) : null;

        if ($case === null) {
            $this->refuse("{$path}.{$name}", FormDefinitionError::SettingInvalid);
        }

        return (string) $case->value;
    }

    /**
     * A text without the spaces around it; none when it is left out or empty.
     *
     * @param  array<string, mixed>  $settings
     */
    protected function tidyText(array $settings, string $name, int $maxLength, string $path): ?string
    {
        $value = $settings[$name] ?? null;

        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            $this->refuse("{$path}.{$name}", FormDefinitionError::SettingInvalid);
        }

        $text = trim($value);

        if (mb_strlen($text) > $maxLength) {
            $this->refuse("{$path}.{$name}", FormDefinitionError::SettingTooLong);
        }

        return $text === '' ? null : $text;
    }

    /**
     * A whole number from one up to the highest, such as a number of characters; none when it is left out or empty.
     *
     * @param  array<string, mixed>  $settings
     */
    protected function tidyLimit(array $settings, string $name, int $highest, string $path): ?int
    {
        $value = $settings[$name] ?? null;

        if ($value === null || $value === '') {
            return null;
        }

        $limit = $this->wholeNumber($value);

        if ($limit === null) {
            $this->refuse("{$path}.{$name}", FormDefinitionError::SettingInvalid);
        }

        if ($limit < 1 || $limit > $highest) {
            $this->refuse("{$path}.{$name}", FormDefinitionError::SettingOutOfRange);
        }

        return $limit;
    }

    /**
     * A number of at most twelve digits before and six after the decimal sign, a comma or a point; whole as an int.
     * None when it is left out or empty.
     *
     * @param  array<string, mixed>  $settings
     */
    protected function tidyNumber(array $settings, string $name, string $path): int|float|null
    {
        $value = $settings[$name] ?? null;

        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value) && $this->mayGroupThousands(trim($value))) {
            $this->refuse("{$path}.{$name}", FormDefinitionError::SettingInvalid);
        }

        $text = is_int($value) || is_float($value) ? (string) $value : (is_string($value) ? str_replace(',', '.', trim($value)) : '');

        if (preg_match('/^-?\d{1,12}(?:\.\d{1,6})?$/', $text) !== 1) {
            $this->refuse("{$path}.{$name}", FormDefinitionError::SettingInvalid);
        }

        return (float) $text === floor((float) $text) ? (int) $text : (float) $text;
    }

    /**
     * A point before three digits (1.000, 12.500) separates thousands as often as decimals, so it is read neither
     * way: nothing typed silently becomes another number.
     */
    protected function mayGroupThousands(string $text): bool
    {
        return preg_match('/^-?\d+(?:\.\d{3})+$/', $text) === 1;
    }

    /**
     * The options of a choice, choices or select, each without the spaces around it.
     *
     * @param  array<string, mixed>  $settings
     * @return non-empty-list<string>
     */
    protected function tidyOptions(array $settings, string $path): array
    {
        $value = $settings['options'] ?? [];

        if (! is_array($value) || ! array_is_list($value)) {
            $this->refuse("{$path}.options", FormDefinitionError::SettingInvalid);
        }

        if ($value === []) {
            $this->refuse("{$path}.options", FormDefinitionError::OptionsMissing);
        }

        if (count($value) > self::OPTIONS_MAX) {
            $this->refuse("{$path}.options", FormDefinitionError::TooManyOptions);
        }

        $options = [];
        $seen = [];

        foreach ($value as $index => $option) {
            if (! is_string($option)) {
                $this->refuse("{$path}.options.{$index}", FormDefinitionError::SettingInvalid);
            }

            $option = trim($option);
            $this->refuseWhen($option === '', "{$path}.options.{$index}", FormDefinitionError::OptionMissing);
            $this->refuseWhen(mb_strlen($option) > self::OPTION_MAX_LENGTH, "{$path}.options.{$index}", FormDefinitionError::SettingTooLong);
            $this->refuseWhen(isset($seen[mb_strtolower($option)]), "{$path}.options.{$index}", FormDefinitionError::OptionRepeated);

            $seen[mb_strtolower($option)] = true;
            $options[] = $option;
        }

        return $options;
    }

    /**
     * A whole number given as an int or as digits; none for anything else.
     */
    protected function wholeNumber(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && preg_match('/^\d{1,9}$/', trim($value)) === 1 ? (int) trim($value) : null;
    }

    protected function refuseWhen(bool $refused, string $path, FormDefinitionError $error): void
    {
        if ($refused) {
            $this->refuse($path, $error);
        }
    }

    protected function refuse(string $path, FormDefinitionError $error): never
    {
        throw InvalidFormDefinition::at($path, $error);
    }
}
