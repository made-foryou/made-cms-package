<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\RenamedTag;
use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Exceptions\InvalidTagName;
use Made\CmsPackage\Content\Exceptions\TagNameTaken;
use Made\CmsPackage\Content\Exceptions\TagNameTooLong;
use Made\CmsPackage\Content\Exceptions\TagNotFound;
use Made\CmsPackage\Content\Models\Tag;

final class RenameTag
{
    use AsAction;

    /**
     * Gives a tag another name. A name another tag has, in any capitals, is refused, unless the editor confirmed
     * putting the two together: then the tag goes into that tag, which keeps its name (MergeTags).
     *
     * @param  bool  $merge  whether the editor confirmed putting it together with a tag that has the name
     *
     * @throws TagNotFound
     * @throws TagNameTaken when another tag has the name and the editor did not confirm putting them together
     * @throws InvalidTagName
     * @throws TagNameTooLong
     */
    public function handle(int $tagId, string $name, bool $merge = false): RenamedTag
    {
        $name = TagName::fromString($name);
        $tag = Tag::query()->find($tagId) ?? throw TagNotFound::id($tagId);
        $other = Tag::query()->named($name)->whereKeyNot($tag->id)->first();

        if ($other !== null && $merge) {
            return new RenamedTag($tag->name, MergeTags::run($tag->id, $other->id), merged: true);
        }

        if ($other !== null) {
            throw TagNameTaken::by($other->id, $other->name);
        }

        try {
            // Its own transaction: a refusal of the unique key, when another tag took the name meanwhile, aborts
            // nothing around it on PostgreSQL.
            return DB::transaction(function () use ($tagId, $name): RenamedTag {
                $tag = Tag::query()->lockedForChange([$tagId])->first() ?? throw TagNotFound::id($tagId);
                $from = $tag->name;
                $tag->update(['name' => $name->value, 'key' => $name->key()]);

                return new RenamedTag($from, $tag, merged: false);
            });
        } catch (UniqueConstraintViolationException) {
            $other = Tag::query()->named($name)->first();

            throw TagNameTaken::by($other->id ?? $tagId, $name->value);
        }
    }
}
