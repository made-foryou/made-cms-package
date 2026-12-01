<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A page of the site visitors came from to a dead door, by its address within its route group.
 */
final readonly class DoorReferrer
{
    public function __construct(
        public PagePath $path,
        public ?PageNode $page,
        public int $hits,
    ) {}
}
