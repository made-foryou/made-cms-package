<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The tags an editor chose for a page: the ones ticked, and a name that becomes a tag next to them.
 */
final readonly class PageTagChoice
{
    /**
     * @param  list<int>  $tagIds  the ids of the ticked tags; an id that is no tag is passed over
     * @param  string|null  $newName  a name as typed for a tag next to them (MakeTag); null for none
     */
    public function __construct(
        public array $tagIds,
        public ?string $newName = null,
    ) {}
}
