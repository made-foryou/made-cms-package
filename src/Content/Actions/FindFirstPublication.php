<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageVersion;

final class FindFirstPublication
{
    use AsAction;

    /**
     * The day a page of the tree first stood on the site, as near as it knows, for the date it gets as an article
     * (ConvertPageToArticle): the oldest version it kept, else its last publication. Null for a draft, which gets its
     * date when it is first published (PutDraftLive). made-cms:prune keeps only the newest versions, so a page that
     * had more than that dates from the oldest one left.
     */
    public function handle(Page $page): ?CarbonImmutable
    {
        if ($page->status !== PageStatus::Published) {
            return null;
        }

        return PageVersion::query()->ofPage($page)->firstPublishedAt() ?? $page->published_at;
    }
}
