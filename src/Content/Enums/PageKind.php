<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * Whether a page is a page of the tree or an article of a collection: the choice of a list that shows both, as the
 * Meta-overzicht does.
 */
enum PageKind: string
{
    case Page = 'page';
    case Article = 'article';

    /**
     * The kind of a page by its collection: an article holds the key of one, a page of the tree none.
     */
    public static function of(?string $collection): self
    {
        return $collection === null ? self::Page : self::Article;
    }
}
