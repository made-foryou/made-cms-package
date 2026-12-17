<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkScope;
use Made\CmsPackage\Content\Enums\LinkStanding;

/**
 * A destination on the screen Links: where it goes, how it opens by default, whether a visitor gets there and on how
 * many pages it stands.
 */
final readonly class ListedLink
{
    /**
     * @param  string|null  $problem  why a visitor does not get there, or what the last check of an address found while
     *                                it is not broken yet: a key of `links.problems`
     * @param  int  $pages  the pages outside the bin it stands on, in either version
     * @param  int  $places  the places on those pages, one in both versions once
     * @param  LinkTargetPage|null  $page  the page of a page or a strip destination, also one in the bin; null once it is gone
     * @param  LinkTargetStrip|null  $strip  null once the strip left its page
     * @param  list<LinkTargetStrip>  $strips  the strips of the page of a strip destination, to tell two of a type apart
     * @param  LinkTargetFile|null  $file  null once the document left the library
     */
    public function __construct(
        public int $id,
        public LinkKind $kind,
        public LinkScope $scope,
        public LinkStanding $standing,
        public ?string $problem,
        public LinkOptions $defaults,
        public int $pages,
        public int $places,
        public ?string $url = null,
        public ?string $email = null,
        public ?string $subject = null,
        public ?string $phone = null,
        public ?int $responseMs = null,
        public ?CarbonImmutable $checkedAt = null,
        public ?LinkTargetPage $page = null,
        public ?LinkTargetStrip $strip = null,
        public array $strips = [],
        public ?LinkTargetFile $file = null,
    ) {}
}
