<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The proposed destination of a dead door, and other pages to choose ("Of kies:", design 9.5).
 */
final readonly class RedirectSuggestions
{
    /**
     * @param  list<PageNode>  $choices  other published pages the sources point at, the home page last
     */
    public function __construct(
        public ?RedirectSuggestion $suggestion,
        public array $choices = [],
    ) {}
}
