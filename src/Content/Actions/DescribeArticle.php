<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\ArticleDescription;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Page;

final class DescribeArticle
{
    use AsAction;

    /**
     * The article the request serves, as the site shows it above its strips (DescribeArticles). Its text follows the
     * strips the request shows (PickStripVersion): the published version for a visitor, the working copy in the edit
     * mode.
     *
     * @throws NotAnArticle when the page is a page of the tree
     * @throws MediaDiskNotUsable when the article has a photo and the media disk gives no url a visitor can open
     */
    public function handle(Page $page): ArticleDescription
    {
        return DescribeArticles::run([$page], followEditMode: true)[0];
    }
}
