<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\RedirectFilter;

/**
 * What the screen Redirects is asked from its address: the filter and what the panel beside the list opens. Never
 * refused: what it does not find gives way.
 */
final readonly class RedirectSearch
{
    /**
     * @param  int|null  $doorId  the dead door to open (cms_not_found_paths)
     * @param  int|null  $redirectId  the redirect to open
     * @param  bool  $new  the form of a new redirect is open, so no dead door opens by itself
     */
    public function __construct(
        public ?RedirectFilter $filter = null,
        public ?int $doorId = null,
        public ?int $redirectId = null,
        public bool $new = false,
    ) {}
}
