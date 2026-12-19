<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\DoorPanel;
use Made\CmsPackage\Content\Data\IgnoredDoor;
use Made\CmsPackage\Content\Data\NotFoundDoor;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectDestination;
use Made\CmsPackage\Content\Data\RedirectRow;
use Made\CmsPackage\Content\Data\RedirectsOverview;
use Made\CmsPackage\Content\Data\RedirectSuggestion;
use Made\CmsPackage\Content\Data\ReferringPage;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\RedirectFilter;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectStanding;
use Made\CmsPackage\Content\Enums\RedirectSuggestionReason;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\Menu;
use Made\CmsPackage\Http\Cms\RedirectLinks;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Cms\Words;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;
use Symfony\Component\HttpFoundation\Response;

/**
 * The screen Redirects (design 9.5, 17.6–17.9b, 17.15): the filters, the dead doors and the ignored addresses, the
 * redirects, and the panel beside them. Content gives facts; the words are made here.
 */
final class RedirectsResponse
{
    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  bool  $editing  the form opens for a chain instead of "Herstellen"
     * @param  array<int, string>  $names  the names of the editors who made the open redirect (NameEditors)
     * @param  string|null  $done  what the last action did, said once in the panel (RedirectsRedirect)
     */
    public static function make(Editor $editor, array $screens, RedirectsOverview $overview, bool $editing = false, array $names = [], ?string $done = null): Response
    {
        return Shell::respond('made-cms-package-launcher::cms.redirects.index', $editor, $screens, Screen::Redirects, [
            'screen' => Screen::Redirects,
            'intro' => self::text('intro'),
            'screenUrl' => Menu::url(Screen::Redirects),
            'newUrl' => RedirectLinks::screen($overview->filter, new: true, panel: true),
            'anchor' => RedirectLinks::PANEL,
            'filters' => self::filters($overview),
            'noRedirects' => $overview->redirectCount === 0,
            'showDoors' => $overview->filter === RedirectFilter::Doors,
            'doors' => array_map(static fn (NotFoundDoor $door): array => self::door($door, $overview), $overview->doors),
            'botDoors' => self::botDoors($overview),
            'ignored' => array_map(self::ignored(...), $overview->ignored),
            'redirects' => array_map(static fn (RedirectRow $row): array => self::row($row, $overview), $overview->redirects),
            'panel' => self::panel($overview, $editing, $names),
            'done' => $done,
        ]);
    }

    /**
     * @return list<array{value: string, label: string, pressed: bool, dot: string|null}>
     */
    private static function filters(RedirectsOverview $overview): array
    {
        $urgent = array_filter($overview->doors, static fn (NotFoundDoor $door): bool => $door->severity === AttentionSeverity::High) !== [];
        $filters = [[
            'value' => RedirectFilter::Doors->value,
            'label' => self::choice('filters.doors', $overview->doorCount),
            'pressed' => $overview->filter === RedirectFilter::Doors,
            'dot' => $overview->doorCount === 0 ? 'goed' : ($urgent || $overview->filter !== RedirectFilter::Doors ? 'alarm' : 'let'),
        ]];

        foreach ([[RedirectFilter::Chains, $overview->chainCount, 'let'], [RedirectFilter::Broken, $overview->brokenCount, 'alarm'], [RedirectFilter::Redirects, $overview->redirectCount, null]] as [$filter, $count, $dot]) {
            if ($count > 0) {
                $filters[] = ['value' => $filter->value, 'label' => self::choice('filters.'.$filter->value, $count), 'pressed' => $overview->filter === $filter, 'dot' => $dot];
            }
        }

        return $filters;
    }

    /**
     * @return array<string, mixed>
     */
    private static function door(NotFoundDoor $door, RedirectsOverview $overview): array
    {
        $google = $door->hitsFrom(VisitSource::Google);
        $meta = [self::choice('doors.hits', $door->hits())];

        if ($google > 0) {
            $meta[] = self::text('doors.google', ['count' => $google]);
        } elseif ($door->people() === 0) {
            $meta[] = self::text('doors.bots');
        }

        return [
            'path' => $door->path->value,
            'meta' => implode(' · ', $meta),
            'dot' => self::severityDot($door->severity),
            'severity' => self::text('doors.severity.'.$door->severity->value),
            'suggestion' => self::suggestionLabel($door->suggestion),
            'url' => RedirectLinks::screen($overview->filter, door: $door->id, panel: true),
            'open' => $overview->door?->door->id === $door->id,
        ];
    }

    /**
     * The dead doors only bots tried, folded away below the list: open only when one of them is open in the panel.
     *
     * @return array{label: string, open: bool, rows: list<array<string, mixed>>}|null
     */
    private static function botDoors(RedirectsOverview $overview): ?array
    {
        if ($overview->botDoors === []) {
            return null;
        }

        $rows = array_map(static fn (NotFoundDoor $door): array => self::door($door, $overview), $overview->botDoors);

        return [
            'label' => self::choice('doors.bots_block', count($rows)),
            'open' => array_filter($rows, static fn (array $row): bool => $row['open'] === true) !== [],
            'rows' => $rows,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function ignored(IgnoredDoor $door): array
    {
        return [
            'path' => $door->path->value,
            'meta' => self::text('ignored.meta', ['day' => Day::long($door->ignoredAt, Locale::launcher()), 'hits' => $door->hitsSince]),
            'restoreUrl' => RedirectLinks::restore($door->id),
            'restoreLabel' => self::text('ignored.restore_label', ['path' => $door->path->value]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(RedirectRow $row, RedirectsOverview $overview): array
    {
        return [
            'from' => $row->from->value,
            'to' => self::destination($row->destination),
            'meta' => self::rowMeta($row),
            'tone' => self::tone($row),
            'origin' => self::origin($row),
            'pill' => $row->standing === RedirectStanding::Expired ? self::text('redirects.expired_pill') : (string) $row->type->status(),
            'pillTone' => $row->standing === RedirectStanding::Expired ? 'let-op' : null,
            'action' => self::text($row->standing === RedirectStanding::Chain ? 'redirects.flatten' : 'redirects.edit'),
            'url' => RedirectLinks::screen($overview->filter, redirect: $row->id, panel: true),
            'open' => $overview->redirect?->id === $row->id,
        ];
    }

    private static function rowMeta(RedirectRow $row): string
    {
        $end = self::destination($row->end);

        return match ($row->standing) {
            RedirectStanding::Expired => implode(' · ', array_filter([
                self::text('redirects.expired', ['day' => self::day($row->endsOn)]),
                $row->notFound > 0 ? self::choice('redirects.not_found', $row->notFound) : null,
            ])),
            RedirectStanding::Loops => self::text('redirects.loops', ['hops' => self::path([$row->from, ...$row->hops, $row->from])]),
            RedirectStanding::InBin => self::text('redirects.in_bin', ['title' => self::plain($row->end->deleted?->title) ?? '']),
            RedirectStanding::Gone => self::text('redirects.gone'),
            RedirectStanding::Broken => self::text('redirects.broken', [
                'problem' => (string) __('made-cms-package::links.problems.'.($row->end->problem->value ?? 'broken'), ['target' => (string) $row->end->url], Locale::launcher()),
            ]),
            RedirectStanding::Draft => self::text('redirects.draft', ['title' => self::plain($row->end->page?->title) ?? '']),
            RedirectStanding::Chain => self::text('redirects.chain', ['hops' => self::path([$row->from, ...$row->hops]).' → '.$end, 'end' => $end]),
            RedirectStanding::Works => implode(' · ', array_filter([
                $row->type === RedirectType::Temporary
                    ? ($row->endsOn === null ? self::text('redirects.temporary_open') : self::text('redirects.temporary', ['day' => self::day($row->endsOn)]))
                    : null,
                self::choice('redirects.uses', $row->uses),
                $row->idle ? self::text('redirects.idle') : null,
            ])),
        };
    }

    private static function tone(RedirectRow $row): ?string
    {
        return match ($row->standing) {
            RedirectStanding::Loops, RedirectStanding::InBin, RedirectStanding::Gone, RedirectStanding::Broken => 'alarm',
            RedirectStanding::Expired, RedirectStanding::Draft, RedirectStanding::Chain => 'let',
            RedirectStanding::Works => $row->idle ? 'let' : null,
        };
    }

    private static function origin(RedirectRow $row): ?string
    {
        return match ($row->origin) {
            RedirectOrigin::Moved => self::text('redirects.origin.moved', ['day' => self::day($row->createdAt)]),
            RedirectOrigin::Deleted => self::text('redirects.origin.deleted', [
                'title' => self::plain($row->formerTitle) ?? self::text('redirects.origin.a_page'),
                'day' => self::day($row->createdAt),
            ]),
            RedirectOrigin::Imported => self::text('redirects.origin.imported'),
            RedirectOrigin::Manual => null,
        };
    }

    /**
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    private static function panel(RedirectsOverview $overview, bool $editing, array $names): array
    {
        return match (true) {
            $overview->door !== null => self::doorPanel($overview->door, $overview),
            $overview->redirect !== null && $overview->redirect->standing === RedirectStanding::Chain && ! $editing => self::chainPanel($overview->redirect, $overview),
            $overview->redirect !== null => self::formPanel($overview, $overview->redirect, $names),
            $overview->new => self::formPanel($overview, null, $names),
            default => self::emptyPanel($overview),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function doorPanel(DoorPanel $panel, RedirectsOverview $overview): array
    {
        $door = $panel->door;
        $suggestion = $panel->suggestions->suggestion;
        $chips = [];

        $proposed = $suggestion === null || $suggestion->ignores() ? null : ($suggestion->page ?? $suggestion->url);

        foreach ([$proposed, ...$panel->suggestions->choices] as $choice) {
            $value = $choice instanceof PageNode ? $choice->path?->value : $choice;

            if ($value !== null) {
                $chips[] = ['value' => $value, 'label' => $value === PagePath::HOME ? self::text('door.home', ['path' => $value]) : $value];
            }
        }

        $pages = array_map(static fn (ReferringPage $page): string => Emphasis::plain($page->title), $panel->references->pages);

        return [
            'kind' => 'door',
            'path' => $door->path->value,
            'summary' => trim(self::visits($panel).' '.self::history($suggestion)),
            'forwardUrl' => RedirectLinks::forward($door->id),
            'ignoreUrl' => RedirectLinks::ignore($door->id),
            'to' => $suggestion === null || $suggestion->ignores() ? '' : ($suggestion->page?->path->value ?? $suggestion->url ?? ''),
            'toHint' => self::text('door.reasons.'.($suggestion->reason->value ?? 'none')),
            'chips' => $chips,
            'note' => $pages === [] ? self::text('door.note') : self::text('door.note_follow', ['pages' => Words::list($pages, self::text('door.and'))]),
            'filter' => $overview->filter->value,
        ];
    }

    private static function visits(DoorPanel $panel): string
    {
        $door = $panel->door;

        if ($door->hits() === 0) {
            return self::text('door.visits_none');
        }

        $parts = [];
        $sources = $door->hitsPerSource;
        arsort($sources);

        foreach ($sources as $source => $hits) {
            if ($source === VisitSource::Internal->value && $panel->referrers !== []) {
                foreach ($panel->referrers as $referrer) {
                    $parts[] = self::text('door.referrer', ['count' => $referrer->hits, 'page' => self::plain($referrer->page?->title) ?? $referrer->path->value]);
                }

                continue;
            }

            $parts[] = self::text('door.sources.'.$source, ['count' => $hits]);
        }

        return self::choice('door.visits', $door->hits(), ['sources' => Words::list($parts, self::text('door.and'))]);
    }

    private static function history(?RedirectSuggestion $suggestion): string
    {
        $former = $suggestion?->reason === RedirectSuggestionReason::FormerAddress ? $suggestion->former : null;

        return match (true) {
            $former === null => '',
            $former->origin === null => self::text('door.history.bin', ['day' => self::day($former->until), 'title' => self::plain($former->title) ?? '']),
            $former->origin === RedirectOrigin::Moved => self::text('door.history.moved', [
                'path' => $former->path->value,
                'day' => self::day($former->until),
                'to' => $former->page?->path->value ?? $former->url ?? '',
            ]),
            $former->origin === RedirectOrigin::Deleted => self::text('door.history.deleted', [
                'day' => self::day($former->until),
                'title' => self::plain($former->title) ?? self::text('redirects.origin.a_page'),
            ]),
            default => self::text('door.history.imported'),
        };
    }

    /**
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    private static function formPanel(RedirectsOverview $overview, ?RedirectRow $row, array $names): array
    {
        $destinations = array_map(static fn (PageNode $page): array => [
            'id' => $page->id,
            'label' => self::text('form.page_choice', ['title' => Emphasis::plain($page->title), 'path' => $page->path->value ?? '']),
        ], $overview->destinations);
        $page = $row?->destination->page;

        if ($page !== null && array_filter($overview->destinations, static fn (PageNode $each): bool => $each->id === $page->id) === []) {
            array_unshift($destinations, ['id' => $page->id, 'label' => self::text('form.page_choice', ['title' => Emphasis::plain($page->title), 'path' => $page->path->value ?? ''])]);
        }

        $base = [
            'kind' => 'form',
            'editing' => $row !== null,
            'filter' => $overview->filter->value,
            'destinations' => $destinations,
            'fromHint' => self::text('form.from_hint', ['host' => Site::host()]),
            'cancelUrl' => RedirectLinks::screen($overview->filter, panel: true),
        ];

        if ($row === null) {
            return [...$base,
                'eyebrow' => self::text('form.new_eyebrow'),
                'heading' => self::text('form.new_heading'),
                'action' => RedirectLinks::store(),
                'method' => 'POST',
                'submit' => self::text('form.create'),
                'from' => '', 'toKind' => 'page', 'page' => null, 'address' => '', 'type' => RedirectType::Permanent->value, 'endsOn' => '',
                'pill' => null, 'pillTone' => null, 'usage' => null, 'created' => null, 'origin' => null,
                'warning' => null, 'expired' => null, 'chain' => null, 'delete' => null,
            ];
        }

        $creator = $row->createdBy === null ? null : ($names[$row->createdBy] ?? null);
        $usage = self::choice('form.usage', $row->uses);

        return [...$base,
            'eyebrow' => self::text('form.edit_eyebrow'),
            'heading' => $row->from->value.' → '.self::destination($row->destination),
            'action' => RedirectLinks::update($row->id),
            'method' => 'PUT',
            'submit' => self::text('form.save'),
            'from' => $row->from->value,
            'toKind' => $row->destination->kind === LinkKind::Page && $page !== null ? 'page' : 'address',
            'page' => $page?->id,
            'address' => $row->destination->kind === LinkKind::Page ? '' : (string) $row->destination->url,
            'type' => $row->type->value,
            'endsOn' => $row->endsOn?->toDateString() ?? '',
            'pill' => self::text('form.pill.'.$row->standing->value),
            'pillTone' => $row->standing->sendsVisitors() && $row->standing !== RedirectStanding::Chain ? null : 'let-op',
            'usage' => $row->lastUsedAt === null ? $usage : self::text('form.usage_last', ['usage' => $usage, 'day' => self::day($row->lastUsedAt)]),
            'usageTone' => $row->standing->sendsVisitors() ? 'goed' : 'let',
            'created' => $creator === null
                ? self::text('form.created', ['day' => self::day($row->createdAt)])
                : self::text('form.created_by', ['day' => self::day($row->createdAt), 'name' => $creator]),
            'origin' => self::origin($row),
            'warning' => in_array($row->standing, [RedirectStanding::Loops, RedirectStanding::InBin, RedirectStanding::Gone, RedirectStanding::Draft, RedirectStanding::Broken], true)
                ? ['text' => self::rowMeta($row), 'tone' => self::tone($row)]
                : null,
            'expired' => $row->standing === RedirectStanding::Expired ? [
                'title' => self::text('form.expired_title', ['day' => self::day($row->endsOn)]),
                'text' => self::text('form.expired', ['path' => $row->from->value]),
                'extendUrl' => RedirectLinks::extend($row->id),
                'permanentUrl' => RedirectLinks::permanent($row->id),
            ] : null,
            'chain' => $row->standing === RedirectStanding::Chain ? [
                'text' => self::text('form.chain', ['hops' => self::path($row->hops), 'end' => self::destination($row->end)]),
                'url' => RedirectLinks::screen($overview->filter, redirect: $row->id, panel: true),
            ] : null,
            'delete' => [
                'url' => RedirectLinks::destroy($row->id),
                'title' => self::text('form.delete_title', ['path' => $row->from->value]),
                'question' => $row->uses > 0 ? self::choice('form.delete_used', $row->uses) : self::text('form.delete_question'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function chainPanel(RedirectRow $row, RedirectsOverview $overview): array
    {
        $stops = [$row->from->value, ...array_map(static fn (PagePath $hop): string => $hop->value, $row->hops), self::destination($row->end)];
        $now = [];

        foreach (array_slice($stops, 0, -1) as $index => $stop) {
            $now[] = [
                'from' => $stop,
                'to' => $stops[$index + 1],
                'label' => self::text('chain.hop', ['number' => $index + 1, 'status' => $index === 0 ? $row->type->status() : 301]),
            ];
        }

        return [
            'kind' => 'chain',
            'heading' => self::choice('chain.heading', count($now)),
            'text' => self::text('chain.text', ['from' => $row->from->value, 'first' => $stops[1]]),
            'now' => $now,
            'after' => ['from' => $row->from->value, 'to' => self::destination($row->end), 'label' => self::text('chain.direct', ['status' => $row->type->status()])],
            'flattenUrl' => RedirectLinks::flatten($row->id),
            'leaveUrl' => RedirectLinks::screen($overview->filter, panel: true),
            'editUrl' => RedirectLinks::screen($overview->filter, redirect: $row->id, edit: true, panel: true),
            'filter' => $overview->filter->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function emptyPanel(RedirectsOverview $overview): array
    {
        return [
            'kind' => 'empty',
            'text' => match (true) {
                $overview->redirectCount === 0 => self::text('empty.none'),
                $overview->brokenCount > 0 => self::choice('empty.broken', $overview->brokenCount),
                $overview->chainCount > 0 => self::choice('empty.chains', $overview->chainCount),
                default => self::choice('empty.works', $overview->redirectCount),
            },
        ];
    }

    private static function suggestionLabel(?RedirectSuggestion $suggestion): string
    {
        return match (true) {
            $suggestion === null => self::text('doors.no_suggestion'),
            $suggestion->ignores() => self::text('doors.ignore'),
            default => $suggestion->page?->path->value ?? $suggestion->url ?? self::text('doors.no_suggestion'),
        };
    }

    private static function destination(RedirectDestination $destination): string
    {
        return match (true) {
            $destination->kind !== LinkKind::Page => (string) $destination->url,
            $destination->page !== null => $destination->page->path->value ?? Emphasis::plain($destination->page->title),
            $destination->deleted !== null => self::text('redirects.to.bin', ['title' => Emphasis::plain($destination->deleted->title)]),
            default => self::text('redirects.to.gone'),
        };
    }

    private static function severityDot(AttentionSeverity $severity): string
    {
        return match ($severity) {
            AttentionSeverity::High => 'alarm',
            AttentionSeverity::Medium => 'let',
            AttentionSeverity::Low => 'laag',
        };
    }

    /**
     * @param  list<PagePath>  $paths
     */
    private static function path(array $paths): string
    {
        return implode(' → ', array_map(static fn (PagePath $path): string => $path->value, $paths));
    }

    /**
     * The title of a page as a visitor reads it, without the asterisks of its emphasis; null for no page.
     */
    private static function plain(?string $title): ?string
    {
        return $title === null ? null : Emphasis::plain($title);
    }

    private static function day(?CarbonImmutable $day): string
    {
        return $day === null ? '' : Day::long($day, Locale::launcher());
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::redirects.screen.'.$key, $replace, Locale::launcher());
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function choice(string $key, int $count, array $replace = []): string
    {
        return trans_choice('made-cms-package::redirects.screen.'.$key, $count, ['count' => $count, ...$replace], Locale::launcher());
    }
}
