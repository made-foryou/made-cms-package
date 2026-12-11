<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\ArticleHead;
use Made\CmsPackage\Content\Models\Page;

final class DescribeArticleHead
{
    use AsAction;

    /**
     * What the head of an article tells Google and an app next to its meta (DescribePageMeta): when it appeared and
     * was last published, the author a visitor sees and its category. Null for a page of the tree. It reads no strips
     * and no media, so the head of a page never fails on them.
     */
    public function handle(Page $page): ?ArticleHead
    {
        if ($page->collection === null) {
            return null;
        }

        return new ArticleHead(
            datedAt: $page->dated_at,
            publishedAt: $page->published_at,
            authorId: FindShownAuthor::run($page),
            category: $page->category_id === null ? null : DescribeCategories::run([$page->category_id])[$page->category_id] ?? null,
        );
    }
}
