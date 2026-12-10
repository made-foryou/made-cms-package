<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\ArticleFeaturing;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Page;

final class SetArticleFeatured
{
    use AsAction;

    /**
     * Puts an article at the top of the overview of the site, above newer articles, or takes it away from there. It
     * holds at once, outside the draft: an article that is not on the site yet is featured once it appears. Undoing is
     * the same Action with the value from before; the same value writes nothing. It reads the article again with its
     * row locked and decides from that.
     *
     * @throws NotAnArticle when the page is a page of the tree
     */
    public function handle(Page $page, ArticleFeaturing $featuring): Page
    {
        DB::transaction(static function () use ($page, $featuring): void {
            $stored = Page::query()->whereKey($page->getKey())->lockForUpdate()->firstOrFail();
            $page->setRawAttributes($stored->getAttributes(), sync: true);

            if ($page->collection === null) {
                throw NotAnArticle::for($page);
            }

            if ($page->featured === $featuring->featured) {
                return;
            }

            $page->featured = $featuring->featured;

            NotePageEditor::run($page, $featuring->editorId);
            $page->save();
        });

        return $page;
    }
}
