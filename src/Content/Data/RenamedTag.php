<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Tag;

/**
 * A tag after an editor gave it another name: itself under that name, or the tag of that name it went into.
 */
final readonly class RenamedTag
{
    /**
     * @param  string  $from  the name the tag had
     * @param  bool  $merged  whether it went into another tag that had the name already (MergeTags)
     */
    public function __construct(
        public string $from,
        public Tag $tag,
        public bool $merged,
    ) {}
}
