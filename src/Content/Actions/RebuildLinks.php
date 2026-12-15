<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\RebuiltLinks;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;

final class RebuildLinks
{
    use AsAction;

    /**
     * Makes the links of every page destinations (ResolveLinks), fixes the anchors of its strips (FixStripAnchors) and
     * builds where the links are again (SyncLinkUsage), also
     * in the library for a link to a document (SyncMediaUsage), deleted pages too: once on a site that had links before there were destinations, and after content was written
     * without the Actions (a seeder, an import). Every page goes in a transaction of its own with its row locked, so
     * an editor can keep working meanwhile. Making links destinations changes nothing a visitor sees, so it moves
     * neither updated_at nor updated_by. A second run changes nothing.
     */
    public function handle(): RebuiltLinks
    {
        $ids = Page::query()->withTrashed()->orderBy('id')->pluck('id');
        $converted = 0;

        foreach ($ids as $id) {
            DB::transaction(static function () use ($id, &$converted): void {
                $page = Page::query()->withTrashed()->whereKey($id)->lockForUpdate()->first();

                if ($page === null) {
                    return;
                }

                ResolveLinks::run($page);
                FixStripAnchors::run($page);

                if ($page->isDirty()) {
                    Page::withoutTimestamps(static fn (): bool => $page->save());
                    $converted++;
                }

                SyncLinkUsage::run($page);
                SyncMediaUsage::run($page);
            });
        }

        return new RebuiltLinks(pages: $ids->count(), converted: $converted, places: LinkUsage::query()->placeCount());
    }
}
