<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\LinkStanding;

/**
 * What a picker of a link shows of a destination before it is chosen: the destination a link to it becomes, whether it
 * is stored already, how it opens by default, whether a visitor reaches it with what the check found, and the first
 * places on other pages where it stands with the number of those pages.
 */
final readonly class LinkTargetDescription
{
    /**
     * @param  LinkTargetPage|null  $page  the page or article it goes to; null for another kind, or a page that is gone for good
     * @param  list<LinkTargetPlace>  $places
     * @param  string|null  $href  the address a visitor opens; null for a page he cannot open or a file that is gone
     * @param  LinkTargetFile|null  $file  the document it goes to; null for another kind, or a file that left the library
     * @param  list<LinkTargetStrip>  $strips  the strips of the working copy of the page of a page or a strip destination
     *                                         to choose from, in order; only of types in the catalogue
     * @param  LinkTargetStrip|null  $strip  the strip a strip destination goes to; null for another kind, or a strip
     *                                       that left its page
     */
    public function __construct(
        public LinkTarget $target,
        public ?int $linkId,
        public LinkOptions $defaults,
        public LinkStanding $standing,
        public ?int $responseMs,
        public ?CarbonImmutable $checkedAt,
        public array $places,
        public int $pages,
        public ?LinkTargetPage $page = null,
        public ?string $href = null,
        public ?LinkTargetFile $file = null,
        public array $strips = [],
        public ?LinkTargetStrip $strip = null,
    ) {}
}
