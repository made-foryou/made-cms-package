<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Models\Page;

final class FindArticle
{
    use AsAction;

    /**
     * The article of a collection with an id, with its address; null for a page of the tree, an article of another
     * collection or one that is deleted.
     */
    public function handle(Collection $collection, int $id): ?Page
    {
        return Page::query()->articles($collection->key())->with('route')->find($id);
    }
}
