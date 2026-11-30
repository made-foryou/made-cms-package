<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What going over the links of every page found (RebuildLinks).
 */
final readonly class RebuiltLinks
{
    /**
     * @param  int  $pages  the pages read, deleted pages too
     * @param  int  $converted  the pages whose links became destinations
     * @param  int  $places  the places of a link afterwards on every page; a place in the draft and in the published
     *                       version counts once
     */
    public function __construct(
        public int $pages,
        public int $converted,
        public int $places,
    ) {}
}
