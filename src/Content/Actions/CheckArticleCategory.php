<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Models\Category;

final class CheckArticleCategory
{
    use AsAction;

    /**
     * Refuses a category an article of this collection cannot get: one that is gone, or one of another collection.
     *
     * Run it in the transaction that writes the article, after the article: it reads the category with a shared lock
     * (pages first, then categories, the order DeleteCategory keeps), so the category is not taken away or put
     * together with another before the article is saved. Null is no category and always fine.
     *
     * @throws CategoryNotFound
     */
    public function handle(string $collection, ?int $categoryId): void
    {
        if ($categoryId === null) {
            return;
        }

        if (! Category::query()->ofCollection($collection)->lockedForUse([$categoryId])->exists()) {
            throw CategoryNotFound::id($categoryId);
        }
    }
}
