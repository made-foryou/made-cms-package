<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

use Made\CmsPackage\Support\HttpAnswer;

/**
 * Why an address did not work when it was checked (`cms_links.check_reason`), read from what it answered.
 */
enum LinkProblem: string
{
    /** 404: the address does not exist (any more). */
    case NotFound = 'not_found';

    /** 410: the site removed it on purpose. */
    case Removed = 'removed';

    /** 5xx: the server broke on it. */
    case ServerError = 'server_error';

    /** The domain does not exist (any more). */
    case Dns = 'dns';

    /** No answer within the time the check waits. */
    case Timeout = 'timeout';

    /** The server refused or broke off the connection. */
    case Connection = 'connection';

    /** The certificate of the site is invalid, so a browser warns its visitor away. */
    case Tls = 'tls';

    /** It sends visitors from redirect to redirect without end. */
    case Redirects = 'redirects';

    /** 401, 403, 429 or another 4xx: the site refuses the check, a visitor may get in. */
    case Refused = 'refused';

    /** An address on the server itself or a private network, which the check never asks (HttpProbe). */
    case Blocked = 'blocked';

    /**
     * What went wrong at an address, from its answer: null when it answered with the page.
     */
    public static function of(HttpAnswer $answer): ?self
    {
        return match ($answer->failure) {
            HttpAnswer::BLOCKED => self::Blocked,
            HttpAnswer::DNS => self::Dns,
            HttpAnswer::TIMEOUT => self::Timeout,
            HttpAnswer::TLS => self::Tls,
            HttpAnswer::REDIRECTS => self::Redirects,
            HttpAnswer::CONNECTION => self::Connection,
            default => self::ofStatus($answer->status),
        };
    }

    /**
     * Whether it keeps a visitor from the page (decision 2 of #81); the others only keep out the check.
     */
    public function breaks(): bool
    {
        return $this !== self::Refused && $this !== self::Blocked;
    }

    /**
     * Whether one answer settles it: the site said the address is not there, or never lands it. A server error, a
     * domain or a connection may be back the next night.
     */
    public function isDefinite(): bool
    {
        return in_array($this, [self::NotFound, self::Removed, self::Redirects], true);
    }

    /**
     * Whether the server answered it, rather than no answer coming at all.
     */
    public function answered(): bool
    {
        return in_array($this, [self::NotFound, self::Removed, self::ServerError, self::Redirects, self::Refused], true);
    }

    private static function ofStatus(?int $status): ?self
    {
        return match (true) {
            $status === null => self::Connection,
            $status >= 200 && $status < 300 => null,
            $status === 404 => self::NotFound,
            $status === 410 => self::Removed,
            $status >= 500 => self::ServerError,
            $status >= 300 && $status < 400 => self::Redirects,
            default => self::Refused,
        };
    }
}
