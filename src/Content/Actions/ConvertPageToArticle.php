<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\PageTagChoice;
use Made\CmsPackage\Content\Data\PageToArticle;
use Made\CmsPackage\Content\Events\PageConvertedToArticle;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\PageNotConvertible;
use Made\CmsPackage\Content\Exceptions\PageNotFound;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

final class ConvertPageToArticle
{
    use AsAction;

    public function __construct(
        private readonly Collections $collections,
        private readonly Menus $menus,
    ) {}

    /**
     * Makes a page of the tree an article of a collection, the one way a page becomes one: it keeps its id, so its
     * versions, strips, draft, plan, meta, share image and the usage of its media and links stay as they are. A page
     * that is not right under the overview page moves there first (MovePage), which leaves a redirect at every address
     * a published page left. It leaves the main menu and every other menu the site names, whose pages close up, and
     * loses its tags and its page type, which an article never has. It is dated by its first publication
     * (FindFirstPublication) and has no author, so the site shows no name nobody chose.
     *
     * Everything happens in one transaction, all or nothing, on the rows of the page and the overview page locked in
     * the order of their ids, and decided from those (FindConversionRefusal). PageConvertedToArticle waits for the
     * commit.
     *
     * @throws UnknownCollection
     * @throws OverviewPageMissing when no page lists the articles of the collection
     * @throws PageNotFound for a page that is deleted or not there
     * @throws PageNotConvertible
     * @throws PagePathTaken when another request takes the address under the overview page meanwhile
     * @throws PagePathTooLong
     */
    public function handle(PageToArticle $conversion): Page
    {
        $collection = $this->collections->find($conversion->collection);
        $overview = FindOverviewPage::run($collection) ?? throw OverviewPageMissing::for($collection->key());

        $article = DB::transaction(function () use ($conversion, $collection, $overview): Page {
            $page = Page::query()->lockedForChange([$conversion->pageId, $overview->id])->get()->firstWhere('id', $conversion->pageId);

            if ($page === null || $page->trashed()) {
                throw PageNotFound::id($conversion->pageId);
            }

            $refusal = FindConversionRefusal::run($page, $collection, $overview);

            if ($refusal !== null) {
                throw PageNotConvertible::because($refusal, $page);
            }

            if ($page->parent_id !== $overview->id) {
                $page = MovePage::run($page, $overview->id);
            }

            $this->leaveMenusAndTags($page);
            $this->makeArticle($page, $collection);

            RenumberPages::run(Page::query()->inTree()->childrenOf($overview)->inMenuOrder()->ids());

            return $page;
        });

        $article->unsetRelation('route');
        PageConvertedToArticle::dispatch($article);

        return $article;
    }

    /**
     * Takes the page out of every menu the site names next to the main menu and takes its tags away, each through the
     * one Action that writes them; a row of a menu the site dropped stays, passed over like every such row.
     */
    private function leaveMenusAndTags(Page $page): void
    {
        foreach (MenuItem::query()->ofPage($page)->orderBy('menu')->pluck('menu') as $menu) {
            if (is_string($menu) && $menu !== Menus::MAIN && $this->menus->has($menu)) {
                TakePageOutOfMenu::run($page, $menu);
            }
        }

        SyncPageTags::run($page, new PageTagChoice([]));
    }

    private function makeArticle(Page $page, Collection $collection): void
    {
        $page->collection = $collection->key();
        $page->type = null;
        $page->in_menu = false;
        $page->author_id = null;
        $page->dated_at = FindFirstPublication::run($page);
        NotePageEditor::run($page, null);
        $page->save();
    }
}
