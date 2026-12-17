<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkedPlace;
use Made\CmsPackage\Content\Data\LinkOnPage;
use Made\CmsPackage\Content\Data\LinkPage;
use Made\CmsPackage\Content\Data\LinkPanel;
use Made\CmsPackage\Content\Data\LinkSearch;
use Made\CmsPackage\Content\Data\LinksOverview;
use Made\CmsPackage\Content\Data\ListedLink;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Enums\LinkFilter;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkScope;
use Made\CmsPackage\Content\Enums\LinkView;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Strips\Emphasis;

final class OpenLinksOverview
{
    use AsAction;

    /**
     * The one read of the screen Links (design 9.3, 9.4), in a fixed number of queries whatever the number of links and
     * pages: the destinations a page outside the bin links to, in its draft or its published version, the counts of the
     * filters, and what is open.
     *
     * By destination the panel opens the one asked for, also one no place has any more, else the first of the list,
     * with the published pages its places can go to instead.
     * Without a filter the screen shows the one that holds that destination, else what is broken, else the links to
     * other sites, else all. By page it lists every page of the site with its links, and opens only the page asked for.
     * A filter that holds nothing, or that hides the open page, gives way.
     */
    public function handle(LinkSearch $search): LinksOverview
    {
        $places = LinkUsage::query()->outsideBin()->placesPerDestination();
        $links = ListLinks::run(Link::query()->linkedTo()->withDestination()->orderBy('id')->get(), $places);
        $counts = $this->counts($links);

        return $search->view === LinkView::Pages
            ? $this->byPage($search, $links, $places, $counts)
            : $this->byDestination($search, $links, $counts);
    }

    /**
     * @param  list<ListedLink>  $links
     * @param  array<value-of<LinkFilter>, int>  $counts
     */
    private function byDestination(LinkSearch $search, array $links, array $counts): LinksOverview
    {
        $asked = $search->linkId === null ? null : $this->find($links, $search->linkId);
        $filter = $this->filter($search->filter, $asked, $counts);
        $shown = array_values(array_filter($links, static fn (ListedLink $link): bool => $filter->holds($link->scope, $link->standing)));
        usort($shown, fn (ListedLink $one, ListedLink $other): int => $other->pages <=> $one->pages
            ?: strnatcasecmp($this->nameOf($one), $this->nameOf($other))
            ?: $one->id <=> $other->id);
        $open = $asked ?? $shown[0] ?? null;

        return $this->overview($links, $counts, LinkView::Destinations, $filter,
            shown: $shown,
            panel: $open === null ? null : $this->panel($open),
        );
    }

    /**
     * @param  list<ListedLink>  $links
     * @param  list<array{link: int, page: int}>  $places
     * @param  array<value-of<LinkFilter>, int>  $counts
     */
    private function byPage(LinkSearch $search, array $links, array $places, array $counts): LinksOverview
    {
        $known = array_column($links, null, 'id');
        $onPage = [];

        foreach ($places as ['link' => $link, 'page' => $page]) {
            if (isset($known[$link])) {
                $onPage[$page][] = $known[$link];
            }
        }

        $pages = ListPages::run(articles: true)->flatten();
        $open = in_array($search->pageId, array_column($pages, 'id'), true) ? $search->pageId : null;
        $filter = $search->filter ?? LinkFilter::All;
        $holds = static fn (?int $page, LinkFilter $filter): bool => array_any($onPage[$page] ?? [], static fn (ListedLink $link): bool => $filter->holds($link->scope, $link->standing));

        if ($counts[$filter->value] === 0 || ($open !== null && ! $holds($open, $filter))) {
            $filter = LinkFilter::All;
        }

        $shown = array_values(array_filter($pages, static fn (PageNode $page): bool => $filter === LinkFilter::All || $holds($page->id, $filter)));

        return $this->overview($links, $counts, LinkView::Pages, $filter,
            pages: array_map(fn (PageNode $page): LinkPage => $this->page($page, $onPage[$page->id] ?? []), $shown),
            openPage: $open,
            onPage: $open === null ? [] : $this->linksOn($open, $known),
        );
    }

    /**
     * @param  list<ListedLink>  $links
     * @param  array<value-of<LinkFilter>, int>  $counts
     * @param  list<ListedLink>  $shown
     * @param  list<LinkPage>  $pages
     * @param  list<LinkOnPage>  $onPage
     */
    private function overview(array $links, array $counts, LinkView $view, LinkFilter $filter, array $shown = [], array $pages = [], ?LinkPanel $panel = null, ?int $openPage = null, array $onPage = []): LinksOverview
    {
        $checked = array_filter(array_map(static fn (ListedLink $link): ?CarbonImmutable => $link->kind === LinkKind::Address ? $link->checkedAt : null, $links));

        return new LinksOverview(
            view: $view,
            filter: $filter,
            counts: $counts,
            internalBroken: count(array_filter($links, static fn (ListedLink $link): bool => $link->scope === LinkScope::Site && $link->standing->isBroken())),
            links: $shown,
            pages: $pages,
            panel: $panel,
            openPage: $openPage,
            onPage: $onPage,
            checkedAt: $checked === [] ? null : min($checked),
            checkingSince: StartLinkCheck::since(),
        );
    }

    /**
     * @param  list<ListedLink>  $links
     * @return array<value-of<LinkFilter>, int>
     */
    private function counts(array $links): array
    {
        $counts = [];

        foreach (LinkFilter::cases() as $filter) {
            $counts[$filter->value] = count(array_filter($links, static fn (ListedLink $link): bool => $filter->holds($link->scope, $link->standing)));
        }

        return $counts;
    }

    /**
     * The filter that is asked while it holds something, else one that holds the open destination, else the first of
     * broken and elsewhere that holds something.
     *
     * @param  array<value-of<LinkFilter>, int>  $counts
     */
    private function filter(?LinkFilter $asked, ?ListedLink $open, array $counts): LinkFilter
    {
        $fitting = $open === null
            ? [LinkFilter::Broken, LinkFilter::External]
            : array_filter(LinkFilter::cases(), static fn (LinkFilter $filter): bool => $filter->holds($open->scope, $open->standing));

        foreach ([$asked, ...$fitting] as $filter) {
            if ($filter !== null && $counts[$filter->value] > 0) {
                return $filter;
            }
        }

        return LinkFilter::All;
    }

    /**
     * The destination that is asked, also one that stands on no page any more: an address of the panel keeps working
     * after its last place went.
     *
     * @param  list<ListedLink>  $links
     */
    private function find(array $links, int $id): ?ListedLink
    {
        foreach ($links as $link) {
            if ($link->id === $id) {
                return $link;
            }
        }

        return ListLinks::run(Link::query()->whereKey($id)->withDestination()->get(), [])[0] ?? null;
    }

    private function panel(ListedLink $link): LinkPanel
    {
        $stored = Link::query()->findOrFail($link->id);

        return new LinkPanel(
            $link,
            ListLinkPlaces::run(LinkUsage::query()->ofLink($stored)->outsideBin()->orderBy('id')->get()),
            ListIncomingRedirects::run($stored),
            $link->pages === 0 ? [] : array_values(array_filter(
                ListPages::run()->flatten(),
                static fn (PageNode $page): bool => $page->status === PageStatus::Published && $page->path !== null,
            )),
        );
    }

    /**
     * @param  list<ListedLink>  $links  one for every place on the page
     */
    private function page(PageNode $page, array $links): LinkPage
    {
        $working = array_filter($links, static fn (ListedLink $link): bool => ! $link->standing->isBroken());

        return new LinkPage(
            id: $page->id,
            title: $page->title,
            path: $page->path,
            collection: $page->collection,
            site: count(array_filter($working, static fn (ListedLink $link): bool => $link->scope === LinkScope::Site)),
            elsewhere: count(array_filter($working, static fn (ListedLink $link): bool => $link->scope === LinkScope::Elsewhere)),
            broken: count($links) - count($working),
        );
    }

    /**
     * @param  array<int, ListedLink>  $links
     * @return list<LinkOnPage>
     */
    private function linksOn(int $page, array $links): array
    {
        $places = ListLinkPlaces::run(LinkUsage::query()->onPage($page)->outsideBin()->orderBy('id')->get());

        return array_values(array_filter(array_map(
            static fn (LinkedPlace $place): ?LinkOnPage => isset($links[$place->linkId]) ? new LinkOnPage($place, $links[$place->linkId]) : null,
            $places,
        )));
    }

    /**
     * What destinations on as many pages are ordered by.
     */
    private function nameOf(ListedLink $link): string
    {
        return match ($link->kind) {
            LinkKind::Page, LinkKind::Strip => Emphasis::plain((string) $link->page?->title),
            LinkKind::Address => (string) $link->url,
            LinkKind::Email => (string) $link->email,
            LinkKind::Phone => (string) $link->phone,
            LinkKind::File => (string) $link->file?->name,
        };
    }
}
