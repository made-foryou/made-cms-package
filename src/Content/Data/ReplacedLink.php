<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * Where the places of a destination went (ReplaceLink), and what that changed.
 */
final readonly class ReplacedLink
{
    /**
     * @param  int  $linkId  the destination the places have now
     */
    public function __construct(
        public int $linkId,
        public ReplacedLinkDestination $moved,
    ) {}
}
