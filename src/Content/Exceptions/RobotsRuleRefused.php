<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * A rule of robots.txt AddRobotsRule refuses, keyed by "path": it is there already, or it does harm in Google. It is a
 * ValidationException, so any caller gets the message by field; a plain form catches this one refusal and nothing
 * else, to send it back to its own part of the screen.
 */
final class RobotsRuleRefused extends ValidationException
{
    public static function because(string $message): self
    {
        return self::withMessages(['path' => $message]);
    }

    /**
     * The message under the path.
     */
    public function reason(): string
    {
        return $this->errors()['path'][0] ?? $this->getMessage();
    }
}
