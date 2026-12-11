<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\ArticleBasics;
use Made\CmsPackage\Content\Data\PageChanges;
use Made\CmsPackage\Content\Data\UpdatedPage;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Exceptions\InvalidPageSlug;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\PageSlugTooLong;
use Made\CmsPackage\Content\Models\Page;

final class UpdateArticleBasics
{
    use AsAction;

    /**
     * Changes the title and the address of an article (UpdatePage, which sends visitors of the address a published
     * article left on), its author, an editor id the caller checked, with whether visitors see the name, and its
     * category, all or nothing. It holds for the site at once, outside the draft.
     *
     * It reads the article again with its row locked and decides from that, never from the model it is handed.
     * UpdatePage runs inside this transaction, so an address it refuses rolls the author back too. The category is
     * checked after the article is locked (CheckArticleCategory), before anything is written.
     *
     * @throws NotAnArticle when the page is a page of the tree
     * @throws InvalidPageSlug
     * @throws PageSlugTooLong
     * @throws PagePathTaken
     * @throws PagePathTooLong
     * @throws CategoryNotFound when the category is gone or of another collection
     */
    public function handle(Page $page, ArticleBasics $basics): UpdatedPage
    {
        return DB::transaction(static function () use ($page, $basics): UpdatedPage {
            $stored = Page::query()->whereKey($page->getKey())->lockForUpdate()->firstOrFail();
            $page->setRawAttributes($stored->getAttributes(), sync: true);
            $page->unsetRelation('route')->unsetRelation('parent');

            if ($page->collection === null) {
                throw NotAnArticle::for($page);
            }

            CheckArticleCategory::run($page->collection, $basics->categoryId);

            $updated = UpdatePage::run($page, new PageChanges(
                title: $basics->title,
                slug: $basics->slug,
                parentId: $page->parent_id,
                inMenu: $page->in_menu,
                editorId: $basics->editorId,
            ));

            $page->author_id = $basics->authorId;
            $page->author_shown = $basics->authorShown;
            $page->category_id = $basics->categoryId;

            if ($page->isDirty()) {
                NotePageEditor::run($page, $basics->editorId);
                $page->save();
            }

            return $updated;
        });
    }
}
