<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\LinkRel;

/**
 * How a link opens: in a new tab or not, and what its rel tells a search engine. A destination has them as its
 * default; a place may differ from it.
 */
final readonly class LinkOptions
{
    /**
     * @param  list<LinkRel>  $rel  each once, in the order of LinkRel
     */
    public function __construct(
        public bool $newTab,
        public array $rel,
    ) {}
}
