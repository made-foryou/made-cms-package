<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RestoredPage;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Events\PageRestored;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\OverviewPageTaken;
use Made\CmsPackage\Content\Exceptions\PageNotDeleted;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\ParentPageDeleted;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Models\Route;

final class RestorePage
{
    use AsAction;

    /**
     * Brings a deleted page back at the address of its parent and its slug, last among its siblings and last in every
     * menu next to the main menu it was in. The pages under it stay deleted until they are restored themselves. A
     * redirect at that address goes: a page wins an address. When that is the redirect its removal left, the result
     * names the page it sent visitors to: the links and redirects that went there when it was removed stay there.
     * The overview page of a collection comes back only while no other page lists its articles. An article comes back
     * under the overview page there is now (FindArticleOverviewPage), also when the one it hung under is deleted or
     * lost its type, and leaves the places of the tree alone.
     *
     * @throws PageNotDeleted
     * @throws ParentPageDeleted
     * @throws OverviewPageMissing when an article has no overview page to go under
     * @throws OverviewPageTaken
     * @throws PagePathTooLong
     * @throws PagePathTaken
     */
    public function handle(Page $page, ?int $editorId = null): RestoredPage
    {
        if (! $page->trashed()) {
            throw PageNotDeleted::for($page);
        }

        $parent = $page->collection === null ? self::parentOf($page) : FindArticleOverviewPage::run($page) ?? throw OverviewPageMissing::for($page->collection);

        CheckOverviewType::run($page->type, $page);

        $path = PagePath::fromString((string) $parent?->route?->path)->child($page->slug);

        if (! $path->fits()) {
            throw PagePathTooLong::at($path);
        }

        try {
            $formerDestination = DB::transaction(function () use ($page, $parent, $path, $editorId): ?Page {
                // Another request may have restored it since it was read: the row lock makes the second one wait.
                if (! Page::query()->withTrashed()->whereKey($page->id)->lockForUpdate()->firstOrFail()->trashed()) {
                    throw PageNotDeleted::for($page);
                }

                if (Route::query()->ofPages()->atPath($path)->exists()) {
                    throw PagePathTaken::at($path);
                }

                $formerDestination = Redirect::query()->atPath($path)->ofOrigin(RedirectOrigin::Deleted)->with('link.page')->first()?->link?->page;

                RemoveRedirectsAt::run([$path]);

                if ($page->collection === null) {
                    $last = Page::query()->inTree()->childrenOf($parent)->max('position');
                    $page->position = is_numeric($last) ? (int) $last + 1 : 0;
                }

                $page->parent_id = $parent?->id;
                // Restoring always writes (deleted_at), also when the place stays the same.
                $page->updated_by = $editorId;
                $page->restore();
                $page->route()->create(['path' => $path->value]);
                self::putLastInItsMenus($page);

                return $formerDestination;
            });
        } catch (UniqueConstraintViolationException) {
            // Another request stored a page at the address after the check: the unique index of cms_routes is the
            // last guard, and the only one this transaction writes. Caught outside it, so it has been rolled back.
            throw PagePathTaken::at($path);
        }

        PageRestored::dispatch($page->load('route'), $path);

        return new RestoredPage($page, $formerDestination);
    }

    /**
     * The parent of a page of the tree, which has to be on the site for the page to come back.
     *
     * @throws ParentPageDeleted
     */
    private static function parentOf(Page $page): ?Page
    {
        $parent = $page->parent()->withTrashed()->with('route')->first();

        if ($parent?->trashed() === true) {
            throw ParentPageDeleted::for($parent);
        }

        return $parent;
    }

    /**
     * A deleted page kept its rows in the menus next to the main menu: it comes back last in each of them.
     */
    private static function putLastInItsMenus(Page $page): void
    {
        foreach (MenuItem::query()->ofPage($page)->orderBy('menu')->pluck('menu') as $menu) {
            $others = MenuItem::query()->inMenu($menu)->lockedForChange()->get(['id', 'page_id', 'position'])->where('page_id', '!=', $page->id);
            $last = $others->max('position');

            MenuItem::query()->inMenu($menu)->ofPage($page)->toBase()->update(['position' => is_numeric($last) ? (int) $last + 1 : 0]);
        }
    }
}
