<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkPlace;
use Made\CmsPackage\Content\Data\RenderedStrip;
use Made\CmsPackage\Content\Data\RenderedStrips;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Models\Page;

final class RenderStrips
{
    use AsAction;

    /**
     * The strips a visitor sees on the page: the published version, in order, with rendered values.
     * In the edit mode it is the working copy an editor is building: the draft, else the published version (PickStripVersion).
     *
     * Hidden strips are left out, and so are strips of a type that is no longer in the catalogue: their data stays on
     * the page, but there is nothing left to render them with (ListShownStrips).
     *
     * The images of every strip come from the media library at once (FindMedia), as their url, alt text, size and
     * focal point; an image whose file is gone or is no image renders as null. The destinations of every link come at
     * once too (FindLinks): a link to a page a visitor cannot open renders as null. Every strip type gets the page for
     * its extra data (StripType::withPage()), also in the edit mode. Every strip has its anchor (AnchorStrips), the one
     * a link to it lands on, also while a strip before it is hidden.
     *
     * @throws MediaDiskNotUsable when the page shows an image and the media disk gives no url a visitor can open
     */
    public function handle(Page $page): RenderedStrips
    {
        $shown = ListShownStrips::run(PickStripVersion::run($page));
        $ids = [];
        $links = [];

        foreach ($shown as $strip) {
            $ids = [...$ids, ...$strip->type->media($strip->strip->values)];
            $links = [...$links, ...array_map(static fn (LinkPlace $place): array => $place->value, $strip->type->linkPlaces($strip->strip->values))];
        }

        $media = FindMedia::run(array_values(array_unique($ids)));
        $destinations = FindLinks::run($links);
        $anchors = AnchorStrips::run($page);
        $rendered = [];

        foreach ($shown as $strip) {
            $rendered[] = new RenderedStrip(
                $strip->strip->id,
                $strip->strip->type,
                $anchors->of($strip->strip->id) ?? $strip->strip->type,
                $strip->type->render($strip->strip->values, $media, $destinations, $page),
            );
        }

        return new RenderedStrips($rendered);
    }
}
