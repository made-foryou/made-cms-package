<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * An option of a list of the search of the pages screen, with the number of pages of the whole site that answer to it.
 */
final readonly class PageSearchOption
{
    /**
     * @param  string  $value  as the search holds it: a PageState value, a menu key, a type key, a marker or a tag id
     */
    public function __construct(
        public string $value,
        public int $pages,
    ) {}
}
