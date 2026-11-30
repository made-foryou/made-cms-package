<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * Where a redirect sends its visitors now: a page of the site by its address within its route group, or an address
 * as typed, and whether that address is one of the site.
 */
final readonly class RedirectAnswer
{
    public function __construct(
        public int $redirectId,
        public int $status,
        public ?PagePath $page = null,
        public ?string $url = null,
        public bool $onSite = true,
    ) {}
}
