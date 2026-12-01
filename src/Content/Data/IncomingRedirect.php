<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A redirect that sends its visitors to a page: its address and how often it did in the window of the counts
 * (RateNotFoundPath::since()).
 */
final readonly class IncomingRedirect
{
    public function __construct(
        public PagePath $from,
        public int $uses,
    ) {}
}
