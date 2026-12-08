<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\PageTypes\PageType;
use Made\CmsPackage\Content\Strips\StripTypes;

final class StartDraft
{
    use AsAction;

    public function __construct(private readonly StripTypes $stripTypes) {}

    /**
     * Puts the strips a new page of a type starts with (its defaults(), each with its default values and an id of its
     * own) in the draft of the page, through ChangeDraft. A type that starts with no strips leaves the page without a
     * draft. A collection is a type too: its articles start with its defaults().
     *
     * @param  int|null  $editorId  the editor who creates the page; null when that is not known
     */
    public function handle(Page $page, PageType $type, ?int $editorId = null): void
    {
        $strips = array_map($this->stripTypes->find(...), $type->defaults());

        if ($strips === []) {
            return;
        }

        ChangeDraft::run($page, static function (PageStrips $draft, Page $page) use ($strips): void {
            $page->draft_strips = (new PageStrips(array_map(MakeStrip::run(...), $strips)))->toArray();
        }, $editorId);
    }
}
