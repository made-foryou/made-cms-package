<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What sending the places of a destination to another changed.
 */
final readonly class ReplacedLinkDestination
{
    /**
     * @param  int  $pages  the pages whose strips changed
     * @param  int  $places  the places on those pages, a place in the draft and in the published version counted once
     * @param  int  $redirects  the redirects that send their visitors to the other destination now
     * @param  list<string>  $keptRedirects  the addresses of the redirects that stay at their destination: the other
     *                                       one would lead back to them, or is no page or address
     */
    public function __construct(
        public int $pages,
        public int $places,
        public int $redirects,
        public array $keptRedirects = [],
    ) {}
}
