<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Link;

/**
 * Destinations whose places go to another destination.
 */
final readonly class LinkReplacement
{
    /**
     * @param  list<Link>  $from
     * @param  bool  $keepsOpening  whether a place keeps opening as it did (removing a page, forwarding an address), or
     *                              follows the default of the other destination and keeps only what it chose itself
     *                              (replacing a destination in Links)
     */
    public function __construct(
        public array $from,
        public Link $to,
        public bool $keepsOpening = true,
    ) {}

    /**
     * The destination with this id when the replacement takes it away.
     */
    public function of(int $linkId): ?Link
    {
        foreach ($this->from as $link) {
            if ($link->id === $linkId) {
                return $link;
            }
        }

        return null;
    }
}
