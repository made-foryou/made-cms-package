<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What points at a page: the other pages that link to it, in their published strips or their draft, and the redirects
 * that send their visitors to it.
 */
final readonly class PageReferences
{
    /**
     * @param  list<ReferringPage>  $pages  by name
     * @param  int  $links  the places on those pages, a place in the draft and in the published version counted once
     * @param  int  $redirects  the redirects to the page
     */
    public function __construct(
        public array $pages,
        public int $links,
        public int $redirects,
    ) {}

    public function isEmpty(): bool
    {
        return $this->pages === [] && $this->redirects === 0;
    }
}
