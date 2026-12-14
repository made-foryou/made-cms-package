<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\ConversionRefusal;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Route;

final class FindConversionRefusal
{
    use AsAction;

    /**
     * Why a page cannot become an article of a collection, null when it can: the one rule of PreviewPageConversion and
     * ConvertPageToArticle. The home page keeps its place, an article already is one, the page with the overview type
     * lists the articles, and a page under it (a deleted one too, which comes back under its parent) would end up under
     * an article. A page that is not right under the overview page moves there, so its address there has to be free.
     *
     * @param  Page  $overview  the page that lists the articles of the collection (FindOverviewPage)
     */
    public function handle(Page $page, Collection $collection, Page $overview): ?ConversionRefusal
    {
        $page->loadMissing('route');

        return match (true) {
            $page->route?->path === PagePath::HOME => ConversionRefusal::Home,
            $page->collection !== null => ConversionRefusal::Article,
            $page->type === $collection->overviewType() => ConversionRefusal::OverviewPage,
            Page::query()->withTrashed()->childrenOf($page)->exists() => ConversionRefusal::HasChildren,
            self::addressTaken($page, $overview) => ConversionRefusal::AddressTaken,
            default => null,
        };
    }

    /**
     * The address the page gets right under the overview page, when that is another one, already holds a page.
     */
    private static function addressTaken(Page $page, Page $overview): bool
    {
        if ($page->parent_id === $overview->id) {
            return false;
        }

        $overview->loadMissing('route');

        return Route::query()->ofPages()->atPath(PagePath::fromString((string) $overview->route?->path)->child($page->slug))->exists();
    }
}
