<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageTagChoice;
use Made\CmsPackage\Content\Data\TaggedPage;
use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Exceptions\InvalidTagName;
use Made\CmsPackage\Content\Exceptions\PageNotFound;
use Made\CmsPackage\Content\Exceptions\TagNameTooLong;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

final class SyncPageTags
{
    use AsAction;

    /**
     * Gives a page exactly the tags an editor chose: the ticked ones that are there, and a new name as a tag next to
     * them. Tags are labels in the CMS, so the time and the editor of the last change of the page stay as they are.
     *
     * @param  Page|int  $page  the page, or its id as an editor chose it
     *
     * @throws PageNotFound for a page that is deleted or not there, and for an article of a collection
     * @throws InvalidTagName
     * @throws TagNameTooLong
     */
    public function handle(Page|int $page, PageTagChoice $choice): TaggedPage
    {
        $name = $choice->newName === null ? null : TagName::fromString($choice->newName);
        $id = $page instanceof Page ? $page->id : $page;

        return DB::transaction(function () use ($id, $choice, $name): TaggedPage {
            $page = Page::query()->lockedForChange([$id])->first();

            // An article of a collection takes no tags: for the tags of the pages it is not there.
            if ($page === null || $page->trashed() || $page->collection !== null) {
                throw PageNotFound::id($id);
            }

            $ids = $choice->tagIds;

            if ($name !== null) {
                $ids[] = MakeTag::run($name)->id;
            }

            $wanted = Tag::query()->lockedForUse($ids)->pluck('id')->map(intval(...))->all();
            $current = PageTag::query()->ofPage($page)->tagIds();
            $gone = array_values(array_diff($current, $wanted));

            if ($gone !== []) {
                PageTag::query()->ofPage($page)->ofTags($gone)->delete();
            }

            $now = now();

            PageTag::query()->insertOrIgnore(array_map(static fn (int $tag): array => [
                'page_id' => $page->id,
                'tag_id' => $tag,
                'created_at' => $now,
                'updated_at' => $now,
            ], array_values(array_diff($wanted, $current))));

            return new TaggedPage($page, array_values(Tag::query()->whereKey($wanted)->inNameOrder()->pluck('name')->map(strval(...))->all()));
        });
    }
}
