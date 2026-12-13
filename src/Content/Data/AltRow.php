<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\AltStanding;

/**
 * An image as the screen Alt-teksten lists it (ListAltRows): how its alt text stands and the pages it is on.
 */
final readonly class AltRow
{
    /**
     * @param  string  $name  the slug of the file name without extension
     * @param  string|null  $alt  the alt text it has now
     * @param  list<int>  $pages  the pages it is on, in menu order, an article right after the overview it is under:
     *                            every version, never a page in the bin
     * @param  string|null  $firstPage  the name of the first of those pages; null when it is on none
     * @param  CarbonImmutable|null  $describedAt  when its alt text was given or it was made decorative
     * @param  string|null  $firstPageCollection  the key of the collection when that first page is an article; null
     *                                            for a page of the tree and when it is on none
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $alt,
        public AltStanding $standing,
        public array $pages,
        public ?string $firstPage,
        public ?CarbonImmutable $describedAt,
        public ?string $firstPageCollection = null,
    ) {}

    /**
     * Whether the image is on no page: it is only in Media.
     */
    public function isOrphan(): bool
    {
        return $this->pages === [];
    }
}
