<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Exceptions\TagNotFound;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

final class MergeTags
{
    use AsAction;

    /**
     * Puts one tag into another: its pages, deleted ones too, get the other tag, which keeps its name, and the tag goes.
     *
     * @throws TagNotFound
     */
    public function handle(int $fromId, int $intoId): Tag
    {
        return DB::transaction(function () use ($fromId, $intoId): Tag {
            // A fixed order: the pages by id, then the tags by id.
            Page::query()->lockedForChange(PageTag::query()->ofTags([$fromId, $intoId])->pageIds())->pluck('id');
            $tags = Tag::query()->lockedForChange([$fromId, $intoId])->get()->keyBy('id');
            $from = $tags->get($fromId) ?? throw TagNotFound::id($fromId);
            $into = $tags->get($intoId) ?? throw TagNotFound::id($intoId);

            if ($from->is($into)) {
                return $into;
            }

            $now = now();

            PageTag::query()->insertOrIgnore(array_map(static fn (int $page): array => [
                'page_id' => $page,
                'tag_id' => $into->id,
                'created_at' => $now,
                'updated_at' => $now,
            ], PageTag::query()->ofTag($from)->pageIds()));

            $from->delete();

            return $into;
        });
    }
}
