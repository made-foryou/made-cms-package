<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\Page;

final class FindGooglebotVisit
{
    use AsAction;

    /**
     * The last day Googlebot fetched a page, in any route group, as the counts of the site know it: null when it did
     * not since the oldest count kept (`address_hits.keep_days`), or the page has no address.
     */
    public function handle(Page $page): ?CarbonImmutable
    {
        if ($page->route === null) {
            return null;
        }

        return AddressHit::query()
            ->at(PagePath::fromString($page->route->path))
            ->outcome(HitOutcome::Page)
            ->from(VisitSource::Googlebot)
            ->lastDay();
    }
}
