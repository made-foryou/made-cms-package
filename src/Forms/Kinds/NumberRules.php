<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Data\FieldParts;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;

final class NumberRules extends KindRules
{
    /**
     * The longest word after the number, such as "personen".
     */
    public const int UNIT_MAX_LENGTH = 30;

    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['min', 'max', 'unit', 'whole'], $path);

        $min = $this->tidyNumber($settings, 'min', $path);
        $max = $this->tidyNumber($settings, 'max', $path);
        $unit = $this->tidyText($settings, 'unit', self::UNIT_MAX_LENGTH, $path);
        $whole = $this->tidyBool($settings, 'whole', true, $path);

        $this->refuseWhen($whole && is_float($min), "{$path}.min", FormDefinitionError::SettingInvalid);
        $this->refuseWhen($whole && is_float($max), "{$path}.max", FormDefinitionError::SettingInvalid);
        $this->refuseWhen($min !== null && $max !== null && $max < $min, "{$path}.max", FormDefinitionError::RangeReversed);

        return ['min' => $min, 'max' => $max, 'unit' => $unit, 'whole' => $whole];
    }

    /**
     * A number with a comma or a point before its decimals, of at most twelve digits before and six after it.
     * A point before three digits is refused: it may separate thousands.
     */
    protected function answer(mixed $sent, array $settings, CarbonImmutable $today): int|float|null
    {
        $text = $this->sentLine($sent);

        if ($text === null) {
            return null;
        }

        $whole = $this->boolSetting($settings, 'whole', true);
        $text = str_replace(' ', '', $text);

        if (is_string($sent) && $this->mayGroupThousands($text)) {
            $this->refuseAnswer(AnswerError::ThousandsSeparator);
        }

        $text = str_replace(',', '.', $text);

        if (preg_match('/^-?\d{1,12}(?:\.\d{1,6})?$/', $text) !== 1) {
            $this->refuseAnswer($whole ? AnswerError::NotWhole : AnswerError::NotANumber);
        }

        $number = (float) $text === floor((float) $text) ? (int) $text : (float) $text;

        if ($whole && is_float($number)) {
            $this->refuseAnswer(AnswerError::NotWhole);
        }

        $min = $this->numberSetting($settings, 'min');
        $max = $this->numberSetting($settings, 'max');

        if (($min !== null && $number < $min) || ($max !== null && $number > $max)) {
            $this->refuseAnswer(AnswerError::OutOfRange, array_filter(['min' => $min, 'max' => $max], fn (int|float|null $bound): bool => $bound !== null));
        }

        return $number;
    }

    /**
     * The number with the decimal sign of the language, without thousands separators, and its word after it.
     */
    protected function answerText(mixed $answer, array $settings): ?string
    {
        if (! is_int($answer) && ! is_float($answer)) {
            return null;
        }

        $number = is_int($answer) ? (string) $answer : rtrim(rtrim(number_format($answer, 6, '.', ''), '0'), '.');
        $number = str_replace('.', (string) __('made-cms-package::forms.answers.decimal'), $number);
        $unit = $this->stringSetting($settings, 'unit');

        return $unit === null ? $number : "{$number} {$unit}";
    }

    public function parts(array $settings): FieldParts
    {
        return new FieldParts(unit: $this->stringSetting($settings, 'unit'));
    }

    protected function checks(array $settings): array
    {
        $range = array_filter(['min' => $this->numberSetting($settings, 'min'), 'max' => $this->numberSetting($settings, 'max')], fn (int|float|null $bound): bool => $bound !== null);
        $checks = [
            new AnswerRefusal($this->boolSetting($settings, 'whole', true) ? AnswerError::NotWhole : AnswerError::NotANumber),
            new AnswerRefusal(AnswerError::ThousandsSeparator),
        ];

        return $range === [] ? $checks : [...$checks, new AnswerRefusal(AnswerError::OutOfRange, $range)];
    }

    /**
     * A number stays a text with a keyboard of digits: a browser reads a comma in a field for numbers in its own way.
     */
    protected function attributes(array $settings, CarbonImmutable $today): array
    {
        return ['type' => 'text', 'inputmode' => $this->boolSetting($settings, 'whole', true) ? 'numeric' : 'decimal'];
    }
}
