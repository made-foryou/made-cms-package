<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Models\Page;

final class FindArticleAddress
{
    use AsAction;

    /**
     * The address a page of the tree gets as an article (FindConversionRefusal, PreviewPageConversion): the one it has
     * when it lies right under the overview page, else that of the overview page plus its slug, where MovePage puts it.
     *
     * @param  Page  $overview  the page that lists the articles of the collection (FindOverviewPage)
     */
    public function handle(Page $page, Page $overview): PagePath
    {
        $page->loadMissing('route');

        if ($page->parent_id === $overview->id) {
            return PagePath::fromString((string) $page->route?->path);
        }

        $overview->loadMissing('route');

        return PagePath::fromString((string) $overview->route?->path)->child($page->slug);
    }
}
