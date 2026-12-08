<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

/**
 * A collection of the site breaks the rules of a definition; a mistake of the developer, not of an editor.
 */
final class InvalidCollection extends RuntimeException
{
    /**
     * @param  list<string>  $collections
     */
    public static function tooMany(array $collections): self
    {
        return new self('The site defines '.count($collections).' collections ['.implode(', ', $collections).']; Made CMS takes one for now.');
    }

    public static function unknownOverviewType(string $collection, string $type): self
    {
        return new self("Collection [{$collection}] lists its articles on a page of the type [{$type}], which is not in the page types.");
    }
}
