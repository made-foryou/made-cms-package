<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * An alt text DescribeImageInRound refuses, keyed by "alt": the file is no image, or the text is longer than an alt
 * text holds. It is a ValidationException, so any caller gets the message by field; a plain form catches this one
 * refusal and nothing else, to send it back under the field.
 */
final class AltTextRefused extends ValidationException
{
    public static function because(string $message): self
    {
        return self::withMessages(['alt' => $message]);
    }

    /**
     * The message under the field.
     */
    public function reason(): string
    {
        return $this->errors()['alt'][0] ?? $this->getMessage();
    }
}
