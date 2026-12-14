<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A page of the tree that becomes an article of a collection (ConvertPageToArticle, PreviewPageConversion).
 */
final readonly class PageToArticle
{
    /**
     * @param  int  $pageId  the page as it is in the CMS, a draft too
     * @param  string  $collection  the key of the collection whose article it becomes
     */
    public function __construct(
        public int $pageId,
        public string $collection,
    ) {}
}
