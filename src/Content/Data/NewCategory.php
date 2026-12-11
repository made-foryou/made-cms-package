<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A category an editor makes for the articles of a collection.
 */
final readonly class NewCategory
{
    /**
     * @param  string  $collection  the key of the collection (Collection::key())
     * @param  string  $name  the name as the editor typed it; CategoryName checks it
     */
    public function __construct(
        public string $collection,
        public string $name,
    ) {}
}
