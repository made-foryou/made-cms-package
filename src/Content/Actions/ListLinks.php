<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\Eloquent\Collection;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\BrokenLink;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkTargetFile;
use Made\CmsPackage\Content\Data\LinkTargetPage;
use Made\CmsPackage\Content\Data\LinkTargetStrip;
use Made\CmsPackage\Content\Data\ListedLink;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkScope;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Models\Link;

final class ListLinks
{
    use AsAction;

    /**
     * These destinations as the screen Links shows them, in the order they come: judged, named and counted without a
     * query of its own.
     *
     * @param  Collection<int, Link>  $links  loaded with what they go to (LinkBuilder::withDestination())
     * @param  list<array{link: int, page: int}>  $places  the places of these destinations (LinkUsageBuilder::placesPerDestination())
     * @return list<ListedLink>
     */
    public function handle(Collection $links, array $places): array
    {
        $count = [];
        $pages = [];

        foreach ($places as ['link' => $link, 'page' => $page]) {
            $count[$link] = ($count[$link] ?? 0) + 1;
            $pages[$link][$page] = true;
        }

        $strips = [];
        $listed = [];

        foreach ($links as $link) {
            $standing = LinkStanding::ofLink($link);
            $page = $link->page;
            $onPage = [];

            if ($link->kind === LinkKind::Strip && $page !== null) {
                $onPage = $strips[$page->id] ??= ListLinkStrips::run($page);
            }

            $listed[] = new ListedLink(
                id: $link->id,
                kind: $link->kind,
                scope: LinkScope::of($link->kind, $link->url),
                standing: $standing,
                problem: $standing->isBroken() ? BrokenLink::of($link)->problem : $link->check_reason?->value,
                defaults: LinkOptions::fromColumns($link->new_tab, $link->nofollow, $link->sponsored, $link->ugc),
                pages: count($pages[$link->id] ?? []),
                places: $count[$link->id] ?? 0,
                url: $link->url,
                email: $link->email,
                subject: $link->subject,
                phone: $link->phone,
                responseMs: $link->response_ms,
                checkedAt: $link->checked_at,
                page: $page === null ? null : LinkTargetPage::of($page),
                strip: $this->strip($link, $onPage),
                strips: $onPage,
                file: $link->media === null ? null : LinkTargetFile::of($link->media),
            );
        }

        return $listed;
    }

    /**
     * @param  list<LinkTargetStrip>  $strips  those of the working copy of its page
     */
    private function strip(Link $link, array $strips): ?LinkTargetStrip
    {
        if ($link->kind !== LinkKind::Strip || $link->page === null || $link->strip_id === null) {
            return null;
        }

        foreach ($strips as $strip) {
            if ($strip->id === $link->strip_id) {
                return $strip;
            }
        }

        // The draft took it away, while visitors still get it.
        return FindLinkStrip::run($link->page, $link->strip_id);
    }
}
