<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Models\Page;

final class FindArticleOverviewPage
{
    use AsAction;

    public function __construct(private readonly Collections $collections) {}

    /**
     * The page an article hangs under from now on: the overview page of its collection there is now
     * (FindOverviewPage), which a copy and a restored article go under, also when the one it hung under lost its type.
     * Null for a page of the tree, for an article of a collection the site no longer has, and while no page lists the
     * articles.
     */
    public function handle(Page $article): ?Page
    {
        if ($article->collection === null || ! $this->collections->has($article->collection)) {
            return null;
        }

        return FindOverviewPage::run($this->collections->find($article->collection));
    }
}
