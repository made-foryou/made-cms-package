<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\ArticleSummary;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Models\Page;

final class MakeFallbackDescription
{
    use AsAction;

    /**
     * The description Google gets for a page without one of its own. An article follows what the list of the site
     * shows of it: its summary, else the opening of its published text (TakeOpeningSentences), so it never asks for a
     * second text. A page of the tree gets none: Google picks a piece of the page itself, and the Meta-overzicht asks
     * for one.
     */
    public function handle(Page $page): ?string
    {
        if ($page->collection === null) {
            return null;
        }

        return $page->summary ?? TakeOpeningSentences::run(PageStrips::fromArray($page->strips), ArticleSummary::maxLength());
    }
}
