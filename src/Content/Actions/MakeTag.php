<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Models\Tag;

final class MakeTag
{
    use AsAction;

    /**
     * Hands back the tag with this name, in any capitals and with the name it has, or makes it with the name as typed.
     * The one place a tag comes about.
     */
    public function handle(TagName $name): Tag
    {
        $now = now();

        // Two editors who make the same tag at once: the unique key keeps one row, without a refusal that would abort
        // the transaction around it on PostgreSQL.
        Tag::query()->insertOrIgnore([
            'name' => $name->value,
            'key' => $name->key(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return Tag::query()->named($name)->firstOrFail();
    }
}
