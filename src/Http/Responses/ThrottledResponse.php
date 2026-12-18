<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\JsonResponse;

/**
 * The answer when the launcher asks too often: a translated message and when to try again.
 */
final class ThrottledResponse
{
    /**
     * The longest wait that is still said in seconds.
     */
    private const int LONGEST_IN_SECONDS = 90;

    /**
     * @param  array<string, mixed>  $headers
     */
    public static function make(array $headers): JsonResponse
    {
        return new JsonResponse([
            'message' => self::message($headers),
            'retry_after' => self::seconds($headers),
        ], 429, $headers);
    }

    /**
     * How long to wait, in words: for the launcher, and under the field of a plain form that asked too often.
     *
     * @param  array<string, mixed>  $headers
     */
    public static function message(array $headers): string
    {
        $seconds = self::seconds($headers);

        // A limit per hour can ask to wait most of an hour, which reads better in minutes.
        return $seconds > self::LONGEST_IN_SECONDS
            ? (string) __('made-cms-package::launcher.errors.throttled_minutes', ['minutes' => (string) (int) ceil($seconds / 60)])
            : (string) __('made-cms-package::launcher.errors.throttled', ['seconds' => (string) $seconds]);
    }

    /**
     * @param  array<string, mixed>  $headers
     */
    private static function seconds(array $headers): int
    {
        return max(1, is_numeric($headers['Retry-After'] ?? null) ? (int) $headers['Retry-After'] : 60);
    }
}
