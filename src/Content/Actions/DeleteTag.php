<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\DeletedTag;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

final class DeleteTag
{
    use AsAction;

    /**
     * Takes a tag off every page, deleted ones too, and away; nothing for a tag that is gone already.
     */
    public function handle(int $tagId): ?DeletedTag
    {
        return DB::transaction(function () use ($tagId): ?DeletedTag {
            // A fixed order: the pages by id, then the tag.
            Page::query()->lockedForChange(PageTag::query()->ofTag($tagId)->pageIds())->pluck('id');
            $tag = Tag::query()->lockedForChange([$tagId])->first();

            if ($tag === null) {
                return null;
            }

            $pages = PageTag::query()->ofTag($tag)->ofPagesNotDeleted()->count();
            $tag->delete();

            return new DeletedTag($tag->name, $pages);
        });
    }
}
