<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Models\Page;

final class FindShownAuthor
{
    use AsAction;

    /**
     * The editor a visitor sees as the author of an article: its author while the editor shows the name; null for
     * none, also for a page of the tree.
     */
    public function handle(Page $page): ?int
    {
        return $page->author_shown ? $page->author_id : null;
    }
}
