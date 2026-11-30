<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Illuminate\Validation\ValidationException;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectTrace;

/**
 * A redirect the Content Actions refuse, keyed by the field it is about: "from" (the address is a page, a redirect or
 * too long), "to" (itself, a loop, no page or address, a page that is gone) or "ends_on" (a last day that passed), with
 * the message of `redirects.refused`. It is a ValidationException, so any caller gets the message by field.
 */
final class RedirectRefused extends ValidationException
{
    /**
     * @param  array<string, string>  $replace
     */
    public static function from(string $key, array $replace = []): self
    {
        return self::withMessages(['from' => self::text($key, $replace)]);
    }

    /**
     * @param  array<string, string>  $replace
     */
    public static function to(string $key, array $replace = []): self
    {
        return self::withMessages(['to' => self::text($key, $replace)]);
    }

    public static function endsOn(string $key): self
    {
        return self::withMessages(['ends_on' => self::text($key)]);
    }

    /**
     * A destination that leads back to the address it would send visitors on from: straight away, or through the
     * redirects it passes.
     */
    public static function looping(RedirectTrace $trace, PagePath $from): self
    {
        return $trace->hops === []
            ? self::to('same')
            : self::to('loop', ['to' => $trace->hops[0]->value, 'from' => $from->value]);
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

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::redirects.refused.'.$key, $replace);
    }
}
