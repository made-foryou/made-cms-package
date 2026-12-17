<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTargetStrip;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\StripTypes;

final class FindLinkStrip
{
    use AsAction;

    public function __construct(
        private readonly StripTypes $types,
    ) {}

    /**
     * The strip a link goes to as the working copy of its page holds it, else as the published version does; null when
     * neither holds it or its type left the catalogue.
     */
    public function handle(Page $page, string $id): ?LinkTargetStrip
    {
        $strip = PageStrips::fromArray($page->draft_strips ?? $page->strips)->find($id) ?? PageStrips::fromArray($page->strips)->find($id);

        if ($strip === null || ! $this->types->has($strip->type)) {
            return null;
        }

        $type = $this->types->find($strip->type);

        return new LinkTargetStrip(
            id: $strip->id,
            label: $type->label(),
            summary: $type->summary($strip->values),
            anchor: (string) AnchorStrips::run($page)->of($strip->id),
            presence: LocateStrip::run($page, $strip->id),
        );
    }
}
