<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Models\Link;

final class UpdateLinkDefaults
{
    use AsAction;

    /**
     * Gives a destination another default (the screen Links): every place that made no choice of its own opens that way
     * at once, on the site and in the drafts. It writes the destination only, so a place keeps its own choice, also
     * while the default happens to be the same. A kind knows only the options LinkKind says it has; the others stay off.
     */
    public function handle(Link $link, LinkOptions $options): Link
    {
        return DB::transaction(static function () use ($link, $options): Link {
            $stored = Link::query()->whereKey($link->id)->lockForUpdate()->firstOrFail();
            $rels = $stored->kind->hasRel() ? $options->rel : [];

            $stored->fill([
                'new_tab' => $stored->kind->opensInTab() && $options->newTab,
                'nofollow' => in_array(LinkRel::Nofollow, $rels, true),
                'sponsored' => in_array(LinkRel::Sponsored, $rels, true),
                'ugc' => in_array(LinkRel::Ugc, $rels, true),
            ])->save();

            return $stored;
        });
    }
}
