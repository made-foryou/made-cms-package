<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Models\Page;

final class PickStripVersion
{
    use AsAction;

    public function __construct(
        private readonly EditMode $mode,
    ) {}

    /**
     * The version of the strips of a page this request shows: the published version, and in the edit mode the working
     * copy an editor is building, the draft, else the published version. Which of them a visitor sees is
     * ListShownStrips.
     */
    public function handle(Page $page): PageStrips
    {
        return PageStrips::fromArray($this->mode->active ? ($page->draft_strips ?? $page->strips) : $page->strips);
    }
}
