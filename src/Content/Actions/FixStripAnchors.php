<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Models\Page;

final class FixStripAnchors
{
    use AsAction;

    /**
     * Fixes the anchors of the strips of both versions of a page as AnchorStrips gives them (cms_pages.strip_anchors),
     * so an anchor stays with its strip from now on. It only changes the attribute when the anchors differ; the caller
     * saves (ChangeDraft, RebuildLinks). Fixing an anchor changes nothing a visitor sees.
     */
    public function handle(Page $page): void
    {
        $anchors = AnchorStrips::run($page)->toArray();

        if (($page->strip_anchors ?? []) !== $anchors) {
            $page->strip_anchors = $anchors;
        }
    }
}
