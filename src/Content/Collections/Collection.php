<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Collections;

use Made\CmsPackage\Content\PageTypes\PageType;

/**
 * A collection the site defines, such as its news or its blog: articles that work as pages under one overview page,
 * outside the tree, the menus and the pages screen.
 *
 * A collection is the page type of its articles: strips() and defaults() say which strip types an editor can add to
 * an article and which strips a new one starts with; label() is the name editors see, such as "Nieuws" or "Blog".
 * The key is stored with every article (cms_pages.collection), so it never changes once an article uses it.
 */
abstract class Collection extends PageType
{
    /**
     * The key of the page type of the site whose page lists the articles, e.g. "nieuwsoverzicht". An editor gives one
     * page that type; the articles hang under it, so their addresses follow its address.
     */
    abstract public function overviewType(): string;
}
