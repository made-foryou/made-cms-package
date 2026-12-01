<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

/**
 * What an address answered when HttpProbe asked it: the status of the last answer, or why none came, and how long the
 * answer took. A failure is one of the constants; an answer that ends on a redirect holds both its status and
 * REDIRECTS.
 */
final readonly class HttpAnswer
{
    public const string DNS = 'dns';

    public const string TIMEOUT = 'timeout';

    public const string CONNECTION = 'connection';

    public const string TLS = 'tls';

    public const string REDIRECTS = 'redirects';

    public const string BLOCKED = 'blocked';

    public function __construct(
        public ?int $status = null,
        public ?string $failure = null,
        public ?int $milliseconds = null,
    ) {}
}
