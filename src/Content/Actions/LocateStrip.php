<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Enums\StripPresence;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\StripTypes;

final class LocateStrip
{
    use AsAction;

    public function __construct(
        private readonly StripTypes $types,
    ) {}

    /**
     * The one rule whether a visitor finds a strip of a page, for a link to it: shown while the published version shows
     * it (ListShownStrips), whatever the draft does with it. Else the working copy (the draft, or the published version)
     * tells what comes: shown there, it comes once the page is published; hidden there, it stays away; not there or of a
     * type that left the catalogue, it is gone.
     */
    public function handle(Page $page, string $stripId): StripPresence
    {
        foreach (ListShownStrips::run(PageStrips::fromArray($page->strips)) as $shown) {
            if ($shown->strip->id === $stripId) {
                return StripPresence::Shown;
            }
        }

        $strip = PageStrips::fromArray($page->draft_strips ?? $page->strips)->find($stripId);

        return match (true) {
            $strip === null || ! $this->types->has($strip->type) => StripPresence::Gone,
            $strip->visible => StripPresence::Draft,
            default => StripPresence::Hidden,
        };
    }
}
