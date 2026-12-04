<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips\Fields;

use Closure;
use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\MediaFiles;

/**
 * An amount of money, such as a price or a fee, stored as {"cents": 185050, "currency": "EUR"}; the site gets it in
 * that form, or null when there is none, and writes the amount as it likes.
 *
 * An editor types the amount in euros ("1850", "1850,50" or "1850.5"); a dot between the thousands ("1.850") is no
 * amount. The currency belongs to the field, not to a value. A field that held text before reads a text that is
 * exactly an amount as that amount and any other text as none, and one that held a whole number reads it as euros.
 */
final class Money extends Field
{
    /** The most digits an amount has before its cents, so its cents always fit in an int. */
    private const int MAX_DIGITS = 15;

    private const string AMOUNT_PATTERN = '/^\s*([+-]?)0*(\d+)(?:[.,](\d{1,2}))?\s*$/';

    private ?int $min = null;

    private ?int $max = null;

    private bool $cents = true;

    private string $currency = 'EUR';

    private ?string $prefix = null;

    private ?string $suffix = null;

    public static function make(string $key): self
    {
        return new self($key);
    }

    /**
     * The lowest amount an editor may give, in whole units of the currency (12.5 is € 12,50).
     */
    public function min(int|float $min): self
    {
        $field = clone $this;
        $field->min = (int) round($min * 100);

        return $field;
    }

    /**
     * The highest amount an editor may give, in whole units of the currency.
     */
    public function max(int|float $max): self
    {
        $field = clone $this;
        $field->max = (int) round($max * 100);

        return $field;
    }

    /**
     * Whether only whole amounts may be given, such as a fee of € 25.
     */
    public function withoutCents(bool $withoutCents = true): self
    {
        $field = clone $this;
        $field->cents = ! $withoutCents;

        return $field;
    }

    /**
     * The currency of every amount of the field, as its three letter code: "EUR" unless it is given.
     */
    public function currency(string $currency): self
    {
        $field = clone $this;
        $field->currency = $currency;

        return $field;
    }

    /**
     * The unit before the amount: "€" for euros and the code of any other currency unless it is given, none when it
     * is empty.
     */
    public function prefix(string $prefix): self
    {
        $field = clone $this;
        $field->prefix = $prefix;

        return $field;
    }

    /**
     * The unit after the amount, such as "per jaar".
     */
    public function suffix(string $suffix): self
    {
        $field = clone $this;
        $field->suffix = $suffix;

        return $field;
    }

    /**
     * The default as a stored amount, also when it is given in euros, so a new strip and a new item get it as stored.
     */
    public function getDefault(): mixed
    {
        return $this->normalize($this->default);
    }

    /**
     * Whether an editor could give the default: there is none, or it is an amount the field takes.
     */
    public function hasValidDefault(): bool
    {
        return $this->default === null || $this->refusal($this->default) === null;
    }

    /**
     * The lowest amount, in cents.
     */
    public function getMin(): ?int
    {
        return $this->min;
    }

    /**
     * The highest amount, in cents.
     */
    public function getMax(): ?int
    {
        return $this->max;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function hasCents(): bool
    {
        return $this->cents;
    }

    public function type(): string
    {
        return 'money';
    }

    public function rules(string $path): array
    {
        return [$path => [$this->presence(), $this->amount()]];
    }

    /**
     * @return array{cents: int, currency: string}|null
     */
    public function normalize(mixed $value): ?array
    {
        return $this->stored(self::cents($value));
    }

    /**
     * @return array{cents: int, currency: string}|null
     */
    public function render(mixed $value, ?MediaFiles $media = null, ?LinkDestinations $links = null): ?array
    {
        return $this->stored(self::cents($value));
    }

    /**
     * The amount with its units, the thousands separated and its cents only when it has them: "€ 1.850,50".
     */
    public function summary(mixed $value): ?string
    {
        $cents = self::cents($value);

        if ($cents === null) {
            return null;
        }

        return implode(' ', array_filter(
            [$this->getPrefix(), self::written($cents), $this->suffix],
            static fn (?string $part): bool => $part !== null && $part !== '',
        ));
    }

    protected function details(): array
    {
        return [
            'min' => $this->min,
            'max' => $this->max,
            'cents' => $this->cents,
            'currency' => $this->currency,
            'prefix' => $this->getPrefix(),
            'suffix' => $this->suffix,
            'decimal_separator' => self::separator('decimal'),
            'thousands_separator' => self::separator('thousands'),
        ];
    }

    /**
     * The rule that wants an amount, whole when the field takes no cents, within its limits.
     */
    private function amount(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $refusal = $this->refusal($value);

            if ($refusal !== null) {
                $fail($refusal);
            }
        };
    }

    /**
     * Why the field refuses a value: the message an editor gets, null when it takes the value.
     */
    private function refusal(mixed $value): ?string
    {
        $cents = self::cents($value);

        if ($cents === null) {
            return self::message('money');
        }

        if (! $this->cents && $cents % 100 !== 0) {
            return self::message('money_whole');
        }

        if ($this->min !== null && $cents < $this->min) {
            return self::message('min_numeric', ['min' => $this->limit($this->min)]);
        }

        if ($this->max !== null && $cents > $this->max) {
            return self::message('max_numeric', ['max' => $this->limit($this->max)]);
        }

        return null;
    }

    /**
     * @return array{cents: int, currency: string}|null
     */
    private function stored(?int $cents): ?array
    {
        return $cents === null ? null : ['cents' => $cents, 'currency' => $this->currency];
    }

    private function getPrefix(): ?string
    {
        $prefix = $this->prefix ?? ($this->currency === 'EUR' ? '€' : $this->currency);

        return $prefix === '' ? null : $prefix;
    }

    /**
     * A limit as a message names it: with the unit before it, not the one after ("€ 2.500", not "€ 2.500 per jaar").
     */
    private function limit(int $cents): string
    {
        return implode(' ', array_filter([$this->getPrefix(), self::written($cents)], static fn (?string $part): bool => $part !== null));
    }

    /**
     * The cents an amount holds: a stored amount its cents, a whole number as whole units (a field that was a number,
     * a default), and a text or fraction that is exactly an amount. Null for anything else.
     */
    private static function cents(mixed $value): ?int
    {
        if (is_array($value)) {
            return is_int($value['cents'] ?? null) ? $value['cents'] : null;
        }

        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

        if (! is_string($value) || preg_match(self::AMOUNT_PATTERN, $value, $parts) !== 1 || strlen($parts[2]) > self::MAX_DIGITS) {
            return null;
        }

        $cents = (int) $parts[2] * 100 + (int) str_pad($parts[3] ?? '', 2, '0');

        return $parts[1] === '-' ? -$cents : $cents;
    }

    /**
     * Cents as an amount in the language of the CMS, without a unit: the thousands separated, the cents only when
     * there are any.
     */
    private static function written(int $cents): string
    {
        $units = number_format(intdiv(abs($cents), 100), 0, '', self::separator('thousands'));
        $rest = abs($cents) % 100;

        return ($cents < 0 ? '-' : '').$units.($rest === 0 ? '' : self::separator('decimal').sprintf('%02d', $rest));
    }

    /**
     * @param  'decimal'|'thousands'  $kind
     */
    private static function separator(string $kind): string
    {
        return (string) __("made-cms-package::strips.money.{$kind}_separator");
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function message(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::strips.validation.'.$key, $replace);
    }
}
