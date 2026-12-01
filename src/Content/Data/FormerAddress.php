<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\RedirectOrigin;

/**
 * An address the site had a page at: a redirect a page left when it moved or was removed or one from the former site
 * (its origin), or a page in the bin (no origin), with where its visitors go now.
 */
final readonly class FormerAddress
{
    /**
     * @param  CarbonImmutable  $until  when the address stopped being the page's: the redirect was made, or the page removed
     * @param  string|null  $title  the name of the page it was, when the site still knows it
     * @param  PageNode|null  $page  the published page the redirect sends its visitors to
     * @param  string|null  $url  the address the redirect sends its visitors to
     */
    public function __construct(
        public PagePath $path,
        public CarbonImmutable $until,
        public ?RedirectOrigin $origin = null,
        public ?string $title = null,
        public ?PageNode $page = null,
        public ?string $url = null,
    ) {}
}
