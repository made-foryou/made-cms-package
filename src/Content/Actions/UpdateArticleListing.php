<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\ArticleListing;
use Made\CmsPackage\Content\Data\ArticleSummary;
use Made\CmsPackage\Content\Enums\ShareImageRefusal;
use Made\CmsPackage\Content\Exceptions\ArticlePhotoRefused;
use Made\CmsPackage\Content\Exceptions\ArticleSummaryTooLong;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

final class UpdateArticleListing
{
    use AsAction;

    /**
     * Gives an article what it shows in the list of articles, its photo and its summary, both or neither. It holds for
     * the site at once, outside the draft, and the photo gets its place in cms_media_usages in the same transaction,
     * so the media library keeps it.
     *
     * It reads the article again with its row locked and gives the files of the article their places before it reads
     * the photo, in the order SetPageShareImage does: SyncMediaUsage reads every file of the page with one shared lock
     * in the order of their ids, the order DeleteMedia locks them in. The photo is the image of a shared link to the
     * article too, so it refuses what a shared link cannot show; a refused photo rolls everything back.
     *
     * @throws ArticleSummaryTooLong
     * @throws NotAnArticle when the page is a page of the tree
     * @throws ArticlePhotoRefused when the file is gone, is no image or is an svg
     */
    public function handle(Page $page, ArticleListing $listing): Page
    {
        $summary = ArticleSummary::fromString($listing->summary)?->value;

        DB::transaction(static function () use ($page, $listing, $summary): void {
            $stored = Page::query()->whereKey($page->getKey())->lockForUpdate()->firstOrFail();
            $page->setRawAttributes($stored->getAttributes(), sync: true);

            if ($page->collection === null) {
                throw NotAnArticle::for($page);
            }

            if ($page->photo_id === $listing->photoId && $page->summary === $summary) {
                return;
            }

            $photoChanged = $page->photo_id !== $listing->photoId;
            $page->photo_id = $listing->photoId;
            $page->summary = $summary;

            if ($photoChanged) {
                self::placePhoto($page, $stored);
            }

            NotePageEditor::run($page, $listing->editorId);
            $page->save();
        });

        return $page;
    }

    /**
     * @throws ArticlePhotoRefused
     */
    private static function placePhoto(Page $page, Page $stored): void
    {
        SyncMediaUsage::run($page);

        if ($page->photo_id === null) {
            return;
        }

        $file = Media::query()->lockedForUsage([$page->photo_id])->first();
        $refusal = ShareImageRefusal::of($file?->kind, $file?->mime);

        if ($refusal !== null) {
            $photoId = $page->photo_id;
            $page->setRawAttributes($stored->getAttributes(), sync: true);

            throw ArticlePhotoRefused::because($refusal, $photoId);
        }
    }
}
