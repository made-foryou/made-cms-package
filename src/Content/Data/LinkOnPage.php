<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A link on the page the screen Links opens, with the destination it goes to.
 */
final readonly class LinkOnPage
{
    public function __construct(
        public LinkedPlace $place,
        public ListedLink $link,
    ) {}
}
