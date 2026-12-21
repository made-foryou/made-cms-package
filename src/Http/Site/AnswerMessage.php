<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Enums\AnswerError;

/**
 * The sentence a visitor reads right under a field whose answer does not fit, in the language of the request. It
 * never names the field: the label stands right above it.
 */
final class AnswerMessage
{
    public static function of(AnswerRefusal $refusal): string
    {
        $parameters = $refusal->parameters;

        return match ($refusal->error) {
            AnswerError::OutOfRange => self::range($parameters),
            AnswerError::TooEarly => self::text('too_early.'.self::word($parameters, 'earliest')),
            AnswerError::TooLate => self::text('too_late.'.self::word($parameters, 'latest')),
            default => self::text($refusal->error->value, array_map(self::number(...), $parameters)),
        };
    }

    /**
     * @param  array<string, int|float|string>  $parameters
     */
    private static function range(array $parameters): string
    {
        $bounds = array_map(self::number(...), $parameters);

        return match (true) {
            isset($bounds['min'], $bounds['max']) => self::text('out_of_range.between', $bounds),
            isset($bounds['min']) => self::text('out_of_range.from', $bounds),
            default => self::text('out_of_range.until', $bounds),
        };
    }

    /**
     * A number as the language writes it, 0,5 in Dutch, with the six decimals a field holds at most.
     */
    private static function number(int|float|string $value): string
    {
        if (! is_float($value)) {
            return (string) $value;
        }

        $decimal = self::text('decimal');

        return rtrim(rtrim(number_format($value, 6, $decimal, ''), '0'), $decimal);
    }

    /**
     * @param  array<string, int|float|string>  $parameters
     */
    private static function word(array $parameters, string $name): string
    {
        return (string) ($parameters[$name] ?? '');
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::forms.answers.'.$key, $replace);
    }
}
