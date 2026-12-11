<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\DeletedPage;
use Made\CmsPackage\Content\Data\DeletedPages;
use Made\CmsPackage\Content\Data\DoorPanel;
use Made\CmsPackage\Content\Data\DoorReferrer;
use Made\CmsPackage\Content\Data\IgnoredDoor;
use Made\CmsPackage\Content\Data\NotFoundDoor;
use Made\CmsPackage\Content\Data\NotFoundTally;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Data\RedirectDestination;
use Made\CmsPackage\Content\Data\RedirectRow;
use Made\CmsPackage\Content\Data\RedirectsByPath;
use Made\CmsPackage\Content\Data\RedirectSearch;
use Made\CmsPackage\Content\Data\RedirectsOverview;
use Made\CmsPackage\Content\Data\RedirectSuggestionContext;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\RedirectFilter;
use Made\CmsPackage\Content\Enums\RedirectStanding;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Redirect;

final class OpenRedirectsOverview
{
    use AsAction;

    /** The other pages the open dead door offers to choose ("Of kies:"). */
    public const int CHOICES = 3;

    /**
     * The one read of the screen Redirects (design 9.5, 17.6–17.9b, 17.15), in a fixed number of queries whatever the
     * number of dead doors and redirects: the dead doors of the window of RateNotFoundPath (the urgent, then the most
     * visited first, each with its proposal), the ignored addresses, every redirect with how it stands
     * (RedirectStanding, traced in memory), the counts and the panel. The panel opens the redirect or dead door asked
     * for, else, unless a new redirect is asked, the first dead door, or, when the filter shows only redirects, the
     * first redirect it shows. A filter that counts nothing gives way to the dead doors.
     */
    public function handle(RedirectSearch $search): RedirectsOverview
    {
        $now = CarbonImmutable::now();
        $since = RateNotFoundPath::since($now);
        // A redirect may lead to an article of a collection, so the destinations are looked up among them too.
        $pages = ListPages::run(articles: true);
        $tree = $pages->withoutArticles();
        $deleted = ListDeletedPages::run();
        $redirects = Redirect::query()->with(['route', 'link', 'fromPage'])->get();
        $notFound = AddressHit::query()->outcome(HitOutcome::NotFound)->since($since)->hitsPerPathAndSource();
        $context = MakeRedirectSuggestionContext::run($pages, $deleted, $redirects);

        $rows = $this->rows($redirects, $pages, $deleted, $now, $since, $notFound);
        $doors = $this->doors($since, $notFound, $context);
        $chains = count(array_filter($rows, static fn (RedirectRow $row): bool => $row->standing === RedirectStanding::Chain));
        $broken = count(array_filter($rows, static fn (RedirectRow $row): bool => ! $row->standing->sendsVisitors()));
        $filter = match ($search->filter) {
            RedirectFilter::Chains => $chains > 0 ? RedirectFilter::Chains : RedirectFilter::Doors,
            RedirectFilter::Broken => $broken > 0 ? RedirectFilter::Broken : RedirectFilter::Doors,
            RedirectFilter::Redirects => $rows !== [] ? RedirectFilter::Redirects : RedirectFilter::Doors,
            default => RedirectFilter::Doors,
        };
        $shown = array_values(array_filter($rows, static fn (RedirectRow $row): bool => match ($filter) {
            RedirectFilter::Chains => $row->standing === RedirectStanding::Chain,
            RedirectFilter::Broken => ! $row->standing->sendsVisitors(),
            default => true,
        }));
        $shownDoors = $filter === RedirectFilter::Doors ? $doors : [];

        $redirect = $this->find($rows, $search->redirectId);
        $door = $redirect === null && ! $search->new ? $this->door($doors, $shownDoors, $search->doorId) : null;

        if ($redirect === null && $door === null && ! $search->new && $filter !== RedirectFilter::Doors) {
            $redirect = $shown[0] ?? null;
        }

        return new RedirectsOverview(
            filter: $filter,
            doors: $shownDoors,
            ignored: $this->ignored(),
            redirects: $shown,
            destinations: array_values($context->pages),
            doorCount: count($doors),
            chainCount: $chains,
            brokenCount: $broken,
            redirectCount: count($rows),
            door: $door === null ? null : $this->panel($door, $since, $tree, $context),
            redirect: $redirect,
            new: $search->new && $redirect === null,
        );
    }

    /**
     * @param  Collection<int, Redirect>  $redirects
     * @param  array<string, array<string, int>>  $notFound
     * @return list<RedirectRow>
     */
    private function rows(Collection $redirects, PageTree $tree, DeletedPages $deleted, CarbonImmutable $now, CarbonImmutable $since, array $notFound): array
    {
        $active = array_flip(Redirect::query()->active($now)->pluck('id')->all());
        $idle = array_flip(Redirect::query()->idleSince($now->subYear())->pluck('id')->all());
        $uses = AddressHit::query()->outcome(HitOutcome::Redirected)->since($since)->hitsPerPath();
        $known = RedirectsByPath::of($redirects);
        $pages = [];
        $bin = [];

        foreach ($tree->flatten() as $page) {
            $pages[$page->id] = $page;
        }

        foreach ($deleted->pages as $page) {
            $bin[$page->id] = $page;
        }

        $rows = [];

        foreach ($redirects as $redirect) {
            if ($redirect->route === null || $redirect->link === null) {
                continue;
            }

            $from = PagePath::fromString($redirect->route->path);
            $trace = TraceRedirect::run($redirect->link, $from, $known);
            $destination = $this->destination($redirect->link, $pages, $bin);
            $end = $trace->end->is($redirect->link) ? $destination : $this->destination($trace->end, $pages, $bin);

            $rows[] = new RedirectRow(
                id: $redirect->id,
                from: $from,
                type: $redirect->type,
                origin: $redirect->origin,
                standing: RedirectStanding::of(isset($active[$redirect->id]), $trace, $end),
                destination: $destination,
                end: $end,
                hops: $trace->hops,
                endsOn: $redirect->ends_on,
                createdAt: CarbonImmutable::instance($redirect->created_at ?? $now),
                createdBy: $redirect->created_by,
                lastUsedAt: $redirect->last_used_at,
                uses: $uses[$from->value] ?? 0,
                notFound: array_sum($notFound[$from->value] ?? []),
                idle: isset($idle[$redirect->id]),
                formerTitle: $redirect->fromPage?->title,
            );
        }

        usort($rows, static fn (RedirectRow $a, RedirectRow $b): int => strcmp($a->from->value, $b->from->value) ?: $a->id <=> $b->id);

        return $rows;
    }

    /**
     * @param  array<int, PageNode>  $pages
     * @param  array<int, DeletedPage>  $bin
     */
    private function destination(Link $link, array $pages, array $bin): RedirectDestination
    {
        if ($link->kind !== LinkKind::Page) {
            return new RedirectDestination($link->kind, url: $link->url, check: $link->check_status, problem: $link->check_reason);
        }

        $id = (int) $link->page_id;

        return new RedirectDestination(LinkKind::Page, page: $pages[$id] ?? null, deleted: isset($pages[$id]) ? null : ($bin[$id] ?? null));
    }

    /**
     * @param  array<string, array<string, int>>  $notFound
     * @return list<NotFoundDoor>
     */
    private function doors(CarbonImmutable $since, array $notFound, RedirectSuggestionContext $context): array
    {
        $doors = [];

        foreach (NotFoundPath::query()->listed($since)->get() as $door) {
            $path = PagePath::fromString($door->path);
            $hits = $notFound[$path->value] ?? [];

            $doors[] = new NotFoundDoor(
                id: $door->id,
                path: $path,
                severity: RateNotFoundPath::run(new NotFoundTally($path, $hits)),
                hitsPerSource: $hits,
                firstSeenAt: $door->first_seen_at,
                lastSeenAt: $door->last_seen_at,
                suggestion: SuggestRedirectTarget::run($path, $context)->suggestion,
            );
        }

        usort($doors, static fn (NotFoundDoor $a, NotFoundDoor $b): int => $a->severity->rank() <=> $b->severity->rank()
            ?: $b->hits() <=> $a->hits()
            ?: strcmp($a->path->value, $b->path->value));

        return $doors;
    }

    /**
     * @return list<IgnoredDoor>
     */
    private function ignored(): array
    {
        $ignored = NotFoundPath::query()->ignored()->withoutRoute()->get()
            ->sort(static fn (NotFoundPath $a, NotFoundPath $b): int => strcmp($a->path, $b->path))
            ->values();

        if ($ignored->isEmpty()) {
            return [];
        }

        $days = AddressHit::query()
            ->outcome(HitOutcome::NotFound)
            ->atPaths(array_values($ignored->map(static fn (NotFoundPath $door): PagePath => PagePath::fromString($door->path))->all()))
            ->since(CarbonImmutable::instance($ignored->min('ignored_at')))
            ->hitsPerPathAndDay();

        return array_values($ignored->map(static function (NotFoundPath $door) use ($days): IgnoredDoor {
            $ignoredAt = $door->ignored_at ?? CarbonImmutable::now();
            $since = array_filter($days[$door->path] ?? [], static fn (string $day): bool => $day >= $ignoredAt->toDateString(), ARRAY_FILTER_USE_KEY);

            return new IgnoredDoor($door->id, PagePath::fromString($door->path), $ignoredAt, array_sum($since));
        })->all());
    }

    /**
     * @param  list<RedirectRow>  $rows
     */
    private function find(array $rows, ?int $id): ?RedirectRow
    {
        foreach ($rows as $row) {
            if ($row->id === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param  list<NotFoundDoor>  $doors
     * @param  list<NotFoundDoor>  $shown
     */
    private function door(array $doors, array $shown, ?int $id): ?NotFoundDoor
    {
        foreach ($doors as $door) {
            if ($door->id === $id) {
                return $door;
            }
        }

        return $shown[0] ?? null;
    }

    private function panel(NotFoundDoor $door, CarbonImmutable $since, PageTree $tree, RedirectSuggestionContext $context): DoorPanel
    {
        $byPath = [];

        foreach ($tree->flatten() as $page) {
            if ($page->path !== null) {
                $byPath[$page->path->value] = $page;
            }
        }

        $referrers = [];

        foreach (AddressHit::query()->at($door->path)->outcome(HitOutcome::NotFound)->since($since)->hitsPerReferrer() as $path => $hits) {
            $referrers[] = new DoorReferrer(PagePath::fromString($path), $byPath[$path] ?? null, $hits);
        }

        return new DoorPanel(
            door: $door,
            suggestions: SuggestRedirectTarget::run($door->path, $context, self::CHOICES),
            referrers: $referrers,
            references: ListLinkReferences::run(ListAddressLinks::run($door->path)),
        );
    }
}
