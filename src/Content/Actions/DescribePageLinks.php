<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\BrokenLink;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PageLinkOverview;
use Made\CmsPackage\Content\Enums\LinkScope;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;

final class DescribePageLinks
{
    use AsAction;

    /**
     * The links on the working copy of a page, as the attention point counts them (decision 1 of #96): to the site,
     * elsewhere with their domains, and broken with the first; and the redirects that send their visitors here with
     * their use in the window of the screen Redirects. The places come from `$page->linkPlaces`, which the attention
     * of the page loads already; the pages that link here are ListPageReferences, which the removal reads.
     */
    public function handle(Page $page): PageLinkOverview
    {
        $site = $elsewhere = $broken = 0;
        $domains = [];
        $first = null;

        foreach (ListWorkingCopyLinks::run($page, $page->linkPlaces) as $place) {
            $link = $place->link;

            if ($link === null) {
                continue;
            }

            $scope = LinkScope::of($link->kind, $link->url);

            if (LinkStanding::ofLink($link)->isBroken()) {
                $broken++;
                $first ??= BrokenLink::of($link);
            } elseif ($scope === LinkScope::Site) {
                $site++;
            } elseif ($scope === LinkScope::Elsewhere) {
                $elsewhere++;
                $domains[] = (string) LinkTarget::from(['url' => (string) $link->url])?->host();
            }
        }

        $destination = Link::query()->withKey(LinkTarget::page($page->id)->key())->first();

        return new PageLinkOverview(
            $site,
            $elsewhere,
            array_values(array_unique(array_filter($domains))),
            $broken,
            $first,
            $destination === null ? [] : ListIncomingRedirects::run($destination),
        );
    }
}
