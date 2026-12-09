<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Lang;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\FindMedia;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Data\DeletedPage;
use Made\CmsPackage\Content\Data\ListedArticle;
use Made\CmsPackage\Content\Data\MediaFiles;
use Made\CmsPackage\Content\Data\NewsOverview;
use Made\CmsPackage\Content\Data\NewsSearch;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\PageTypes\PageTypes;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\CardWords;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\NewsAddress;
use Made\CmsPackage\Http\Cms\NewsFilterBar;
use Made\CmsPackage\Http\Cms\NewsLinks;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Cms\PageNote;
use Made\CmsPackage\Http\Cms\PageTypeName;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Cms\Words;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Support\Locale;

/**
 * The news screen (design 1.1 and 1.2): how the articles stand in four cards, the search, and the articles in two
 * groups that fold, what is not on the site yet and what is; a search or filter shows one list of what it finds
 * instead. The articles on the site and the found ones come a round at a time (NewsAddress::ROUND). Before a page
 * lists the articles, the screen says how to get one.
 */
final class NewsResponse
{
    /**
     * The keys of the groups, which pages.js remembers open or closed next to the blocks of the pages screen: with an
     * underscore, which no key of a menu holds, so they never meet.
     */
    public const string UPCOMING = 'news_upcoming';

    public const string LIVE = 'news_live';

    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  int  $shown  how many articles on the site, or found, the lists show (NewsAddress::shown())
     * @param  array<int, string>  $names  the names of the editors a row names, by id (NameEditors)
     */
    public static function make(Editor $editor, array $screens, Collection $collection, NewsOverview $overview, int $shown, array $names, PageTypes $types): Response
    {
        $locale = Locale::launcher();
        $filtered = $overview->search->isFiltered();
        $path = $overview->overviewPage?->route?->path;
        $groups = $filtered ? [] : [
            self::group(self::UPCOMING, 'upcoming', $overview->upcoming, null, $path, $overview, $locale),
            self::group(self::LIVE, 'live', $overview->live, $shown, $path, $overview, $locale),
        ];
        $found = $filtered ? self::group('news_found', 'found', $overview->found, $shown, $path, $overview, $locale) : null;
        $thumbs = self::thumbs([...array_merge(...array_map(static fn (array $group): array => $group['articles'], $groups)), ...($found['articles'] ?? [])]);

        return Shell::respond('made-cms-package-launcher::cms.news.index', $editor, $screens, Screen::News, [
            'screen' => Screen::News,
            'intro' => $path === null
                ? self::text('index.intro_no_page', [], $locale)
                : self::text('index.intro', ['path' => $path], $locale),
            'siteUrl' => $overview->overviewPage?->status === PageStatus::Published ? $path : null,
            'sitePath' => $path,
            // An article lives under the page that lists the articles: without it there is nothing to create one under.
            'createUrl' => $overview->overviewPage === null ? null : NewsLinks::create(),
            'setup' => $overview->overviewPage === null ? [
                'text' => self::text('setup.text', ['type' => PageTypeName::of($types, $collection->overviewType(), $locale)], $locale),
                'createUrl' => PageLinks::create(type: $collection->overviewType()),
                'pagesUrl' => PageLinks::index(),
            ] : null,
            'cards' => $overview->total() === 0 ? [] : self::cards($overview, $locale),
            'indexUrl' => NewsAddress::url(new NewsSearch),
            'search' => $overview->search->text,
            'filterBar' => NewsFilterBar::of($overview, $locale),
            // The address of what the screen shows, as the server reads it, for pages.js to put in the address bar.
            'address' => NewsAddress::url($overview->search, $shown),
            'groups' => array_map(static fn (array $group): array => self::rows($group, $thumbs, $overview, $names, $locale), $groups),
            'foundList' => $found === null ? null : self::rows($found, $thumbs, $overview, $names, $locale),
            'deleted' => array_map(static fn (DeletedPage $article): array => [
                'title' => Emphasis::plain($article->title),
                'path' => $article->formerPath->value,
                'deletedAt' => Day::date($article->deletedAt, $locale),
                // Without a page that lists the articles, there is nothing to put it back under.
                'restoreUrl' => $article->parentDeleted ? null : PageLinks::restore($article->id),
            ], $overview->deleted->pages),
            'keepDays' => (int) config('made-cms-package.pages.keep_deleted_days', 30),
            'treeScript' => LauncherAssetController::url('pages.js'),
        ]);
    }

    /**
     * How the news stands, in four cards counted over every article: what is live and when the latest appeared, what is
     * planned and when the next appears, what has changes in a draft, and what asks attention with why.
     *
     * @return list<array{count: int, text: string, sub: string, tone: string|null}>
     */
    private static function cards(NewsOverview $overview, string $locale): array
    {
        $live = $overview->inState(ArticleState::Live);
        $planned = $overview->inState(ArticleState::Planned);
        $changes = $overview->withChanges();
        $flagged = count($overview->withAttention());
        $latest = array_reduce($live, static fn (?ListedArticle $carry, ListedArticle $article): ?ListedArticle => $article->datedAt !== null && ($carry?->datedAt === null || $article->datedAt->greaterThan($carry->datedAt)) ? $article : $carry);
        $next = $planned[0] ?? null;
        // An article taken off the site was published once: its changes are neither of a live one nor never published.
        $offline = count(array_filter($changes, static fn (ListedArticle $article): bool => $article->takenOff));
        $never = count(array_filter($changes, static fn (ListedArticle $article): bool => ! $article->state->isOnSite() && ! $article->takenOff));
        $counts = array_filter(['changes_never' => $never, 'changes_live' => count($changes) - $never - $offline, 'changes_offline' => $offline]);
        $split = array_map(
            static fn (string $key, int $count): string => trans_choice('made-cms-package::news.index.state.'.$key, $count, ['count' => $count], $locale),
            array_keys($counts),
            array_values($counts),
        );
        $reasons = array_map(
            static fn (AttentionReason $reason): string => (string) __(
                Lang::has('made-cms-package::news.index.state.reasons.'.$reason->value, $locale)
                    ? 'made-cms-package::news.index.state.reasons.'.$reason->value
                    : 'made-cms-package::pages.index.state.reasons.'.$reason->value,
                [],
                $locale,
            ),
            $overview->attention->reasons(),
        );

        return [
            [
                'count' => count($live),
                'text' => trans_choice('made-cms-package::news.index.state.live', count($live), [], $locale),
                'sub' => $latest?->datedAt === null ? self::text('index.state.live_none', [], $locale) : self::text('index.state.live_last', ['day' => Day::date($latest->datedAt, $locale)], $locale),
                'tone' => 'nadruk',
            ],
            [
                'count' => count($planned),
                'text' => self::text('index.state.planned', [], $locale),
                'sub' => $next?->publishAt === null ? self::text('index.state.planned_none', [], $locale) : self::text('index.state.planned_next', ['moment' => Day::at($next->publishAt, $locale)], $locale),
                'tone' => null,
            ],
            [
                'count' => count($changes),
                'text' => self::text('index.state.changes', [], $locale),
                'sub' => $split === [] ? self::text('index.state.changes_none', [], $locale) : implode(', ', $split),
                'tone' => null,
            ],
            [
                'count' => $flagged,
                'text' => trans_choice('made-cms-package::news.index.state.attention', $flagged, [], $locale),
                'sub' => $reasons === [] ? self::text('index.state.attention_none', [], $locale) : Words::list($reasons, (string) __('made-cms-package::media.and', [], $locale)),
                'tone' => $flagged > 0 ? 'aandacht' : null,
            ],
        ];
    }

    /**
     * A group: its articles, a round of them when it comes in rounds, with the way to the next round and the row the
     * focus goes to when it comes in.
     *
     * @param  list<ListedArticle>  $articles
     * @return array{key: string, id: string, name: string, count: int, articles: list<ListedArticle>, noun: string, hint: string, empty: string|null, more: array{url: string, label: string, focus: string, shown: string}|null}
     */
    private static function group(string $key, string $kind, array $articles, ?int $shown, ?string $path, NewsOverview $overview, string $locale): array
    {
        $total = count($articles);
        $visible = $shown === null ? $articles : array_slice($articles, 0, $shown);
        $more = $shown !== null && $total > $shown;

        return [
            'key' => $key,
            'id' => 'made-cms-'.str_replace('_', '-', $key),
            'name' => self::text('groups.'.$kind, [], $locale),
            'count' => $total,
            'articles' => $visible,
            'noun' => trans_choice('made-cms-package::news.groups.articles', $total, [], $locale),
            'hint' => match ($kind) {
                'live' => $path === null ? self::text('groups.live_hint_no_page', [], $locale) : self::text('groups.live_hint', ['path' => $path], $locale),
                default => self::text('groups.'.$kind.'_hint', [], $locale),
            },
            'empty' => $kind === 'found' ? null : self::text('groups.'.$kind.'_empty', [], $locale),
            'more' => ! $more ? null : [
                'url' => NewsAddress::more($overview->search, (int) $shown),
                'label' => self::text('index.more', [], $locale),
                'focus' => self::titleId($articles[$shown]),
                'shown' => self::text('index.shown', ['shown' => $shown, 'total' => $total], $locale),
            ],
        ];
    }

    /**
     * A group with the rows of its articles in place of the articles.
     *
     * @param  array{key: string, id: string, name: string, count: int, articles: list<ListedArticle>, noun: string, hint: string, empty: string|null, more: array{url: string, label: string, focus: string, shown: string}|null}  $group
     * @param  array<int, string|null>  $thumbs  by the id of a file
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    private static function rows(array $group, array $thumbs, NewsOverview $overview, array $names, string $locale): array
    {
        $rows = array_map(static fn (ListedArticle $article): array => self::row($article, $thumbs, $overview, $names, $locale), $group['articles']);
        unset($group['articles']);

        return [...$group, 'rows' => $rows];
    }

    /**
     * @param  array<int, string|null>  $thumbs
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    private static function row(ListedArticle $article, array $thumbs, NewsOverview $overview, array $names, string $locale): array
    {
        $title = Emphasis::plain($article->title);
        $path = $article->path?->value;
        $slug = $path === null ? null : basename($path);

        return [
            'id' => $article->id,
            'rowId' => 'made-cms-bericht-'.$article->id,
            'titleId' => self::titleId($article),
            'title' => $title,
            'titleUrl' => NewsLinks::show($article->id),
            'path' => $path,
            'shortPath' => $slug === null || $slug === '' ? null : '…/'.$slug,
            'thumb' => $article->photoId === null ? null : ($thumbs[$article->photoId] ?? null),
            'state' => $article->state->value,
            'stateLabel' => self::text('state.'.$article->state->value, [], $locale),
            'live' => $article->state->isOnSite(),
            'attention' => ! $overview->attention->of($article->id)->isEmpty(),
            'note' => self::note($article, $overview, $locale),
            'when' => $article->state->isOnSite()
                ? PageNote::changed($article->datedAt ?? $article->updatedAt, $article->authorId === null ? null : ($names[$article->authorId] ?? null), $locale)
                : PageNote::changed($article->updatedAt, $article->updatedBy === null ? null : ($names[$article->updatedBy] ?? null), $locale),
            'editUrl' => PageLinks::edit($article->id),
            'editLabel' => self::text('index.edit_label', ['title' => $title], $locale),
        ];
    }

    /**
     * What an article asks for attention and its draft, as a page says them, and then when it appears: the moment of a
     * planned article or of the planned changes of a live one, or that a draft was never published or taken off the
     * site.
     */
    private static function note(ListedArticle $article, NewsOverview $overview, string $locale): string
    {
        $published = $article->state->isOnSite() || $article->takenOff;
        $notes = PageNote::of($overview->attention->of($article->id), $published, $article->hasDraft, $article->draftStartedAt, CardWords::article(), $locale);

        $notes[] = match (true) {
            $article->state === ArticleState::Draft => $article->takenOff ? self::text('notes.offline', [], $locale) : PageNote::unpublished($article->isEmpty, $locale),
            $article->publishAt === null => null,
            $article->state === ArticleState::Planned => self::text($article->takenOff ? 'notes.returns' : 'notes.planned', ['moment' => Day::at($article->publishAt, $locale)], $locale),
            default => self::text('notes.changes_planned', ['moment' => Day::at($article->publishAt, $locale)], $locale),
        };

        return implode(', ', array_filter($notes, is_string(...)));
    }

    /**
     * The thumbnails of the photos the rows show, read at once; none when the media disk cannot be read.
     *
     * @param  list<ListedArticle>  $articles
     * @return array<int, string|null>
     */
    private static function thumbs(array $articles): array
    {
        $ids = array_values(array_unique(array_filter(array_map(static fn (ListedArticle $article): ?int => $article->photoId, $articles), is_int(...))));

        if ($ids === []) {
            return [];
        }

        try {
            $files = FindMedia::run($ids);
        } catch (MediaDiskNotUsable $exception) {
            report($exception);
            $files = new MediaFiles;
        }

        return array_combine($ids, array_map(static fn (int $id): ?string => $files->find($id)?->thumb, $ids));
    }

    private static function titleId(ListedArticle $article): string
    {
        return 'made-cms-bericht-'.$article->id.'-titel';
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function text(string $key, array $replace, string $locale): string
    {
        return (string) __('made-cms-package::news.'.$key, $replace, $locale);
    }
}
