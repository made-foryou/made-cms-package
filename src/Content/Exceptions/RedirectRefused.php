<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * A redirect the Content Actions refuse, keyed by the field it is about: "from" (the address is a page, a redirect or
 * too long), "to" (itself, a loop, no page or address, a page that is gone) or "ends_on" (a last day that passed). It is
 * a ValidationException, so any caller gets the message by field.
 */
final class RedirectRefused extends ValidationException
{
    public static function from(string $message): self
    {
        return self::withMessages(['from' => $message]);
    }

    public static function to(string $message): self
    {
        return self::withMessages(['to' => $message]);
    }

    public static function endsOn(string $message): self
    {
        return self::withMessages(['ends_on' => $message]);
    }

    /**
     * The field the refusal is about.
     */
    public function field(): string
    {
        return (string) array_key_first($this->errors());
    }

    /**
     * The message under that field.
     */
    public function reason(): string
    {
        return $this->errors()[$this->field()][0] ?? $this->getMessage();
    }
}
