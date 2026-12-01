<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * An address a page left that now sends its visitors on to the address the page has now.
 */
final readonly class ForwardedAddress
{
    public function __construct(
        public int $pageId,
        public PagePath $from,
        public PagePath $to,
    ) {}
}
