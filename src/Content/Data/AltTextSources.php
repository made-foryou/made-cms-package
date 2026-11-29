<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Suggestions\AltTextSource;

/**
 * The sources of a proposed alt text, in the order SuggestAltText asks them; bound in the service provider.
 */
final readonly class AltTextSources
{
    /**
     * @param  list<AltTextSource>  $sources
     */
    public function __construct(
        public array $sources = [],
    ) {}
}
