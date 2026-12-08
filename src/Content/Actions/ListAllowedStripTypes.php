<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\PageTypes\PageType;
use Made\CmsPackage\Content\PageTypes\PageTypes;
use Made\CmsPackage\Content\Strips\StripType;
use Made\CmsPackage\Content\Strips\StripTypes;

final class ListAllowedStripTypes
{
    use AsAction;

    public function __construct(
        private readonly StripTypes $strips,
        private readonly PageTypes $pages,
        private readonly Collections $collections,
    ) {}

    /**
     * The strip types an editor can add to a page, in the order of the catalogue: the page type decides for a page of
     * the tree, its collection for an article. An ordinary page takes every strip type, and so does a page whose type
     * or collection the site no longer defines, so its editor is never stuck.
     *
     * @param  Page|string|null  $for  the page, or the key of a page type; null for an ordinary page
     * @return list<StripType>
     */
    public function handle(Page|string|null $for): array
    {
        $type = $this->typeOf($for);

        if ($type === null) {
            return $this->strips->all();
        }

        return array_values(array_filter($this->strips->all(), static fn (StripType $strip): bool => $type->allows($strip->key())));
    }

    private function typeOf(Page|string|null $for): ?PageType
    {
        if ($for instanceof Page && $for->collection !== null) {
            return $this->collections->has($for->collection) ? $this->collections->find($for->collection) : null;
        }

        $key = $for instanceof Page ? $for->type : $for;

        return $key !== null && $this->pages->has($key) ? $this->pages->find($key) : null;
    }
}
