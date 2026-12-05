<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Page;

/**
 * A page after its tags changed, with the names of the tags it has now.
 */
final readonly class TaggedPage
{
    /**
     * @param  list<string>  $tags  in the order of their names
     */
    public function __construct(
        public Page $page,
        public array $tags,
    ) {}
}
