<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTargetStrip;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Models\Page;

final class ListLinkStrips
{
    use AsAction;

    /**
     * The strips of a page a link can go to, as an editor names them: those of its working copy (the draft, else the
     * published version) of a type in the catalogue, in order.
     *
     * @return list<LinkTargetStrip>
     */
    public function handle(Page $page): array
    {
        $strips = [];

        foreach (PageStrips::fromArray($page->draft_strips ?? $page->strips)->strips as $strip) {
            $described = FindLinkStrip::run($page, $strip->id);

            if ($described !== null) {
                $strips[] = $described;
            }
        }

        return $strips;
    }
}
