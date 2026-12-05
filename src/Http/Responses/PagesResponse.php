<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Data\DeletedPage;
use Made\CmsPackage\Content\Data\DeletedPages;
use Made\CmsPackage\Content\Data\PageAttention;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagesOverview;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\PageFilter;
use Made\CmsPackage\Content\Enums\PageState;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\Menu;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Cms\Words;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Support\Locale;

/**
 * The pages screen (design 15.1): every page in the order of the menu, and the deleted pages that can be restored.
 */
final class PagesResponse
{
    /**
     * How deep dragging and the buttons of the tree hang a page: three levels. Only the tree holds this; "Ligt onder"
     * on the page itself and MovePage go deeper.
     */
    public const int TREE_DEPTH = 3;

    /**
     * From how many pages the tree starts collapsed, every page counted, also the hidden pages and the drafts. Only the
     * start: the browser remembers what an editor opened and closed (pages.js).
     */
    public const int COLLAPSE_FROM = 20;

    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  array<int, string>  $names  the names of the editors who changed the pages last, by id (NameEditors)
     */
    public static function make(Editor $editor, array $screens, PagesOverview $overview, array $names, DeletedPages $deleted): Response
    {
        $locale = Locale::launcher();
        $rows = $overview->shown->flatten();
        $filtered = $overview->search->isFiltered();
        $collapsed = ! $filtered && $overview->count(PageFilter::All) >= self::COLLAPSE_FROM;

        return Shell::respond('made-cms-package-launcher::cms.pages.index', $editor, $screens, Screen::Pages, [
            'screen' => Screen::Pages,
            'createUrl' => PageLinks::create(),
            'cards' => $overview->tree->isEmpty() ? [] : self::cards($overview, $locale),
            'indexUrl' => PageLinks::index(),
            'newsUrl' => in_array(Screen::News, $screens, true) ? Menu::url(Screen::News) : null,
            'search' => $overview->search->text,
            'filter' => $overview->search->filter->value,
            'filtered' => $filtered,
            'filters' => array_map(static fn (PageFilter $filter): array => [
                'value' => $filter->value,
                'label' => (string) __('made-cms-package::pages.index.filters.'.$filter->value, [], $locale),
                'count' => $overview->count($filter),
                'pressed' => $filter === $overview->search->filter,
                'dot' => $filter === PageFilter::Attention,
            ], PageFilter::cases()),
            'found' => trans_choice('made-cms-package::pages.index.found', count($overview->matches), ['count' => count($overview->matches)], $locale),
            'tree' => self::tree($locale),
            'expandAll' => (string) __('made-cms-package::pages.tree.expand_all', [], $locale),
            'collapseAll' => (string) __('made-cms-package::pages.tree.collapse_all', [], $locale),
            'rows' => array_map(static fn (PageNode $node): array => self::row($node, $overview, $names, $collapsed, $locale), $rows),
            'collapsible' => array_filter($rows, static fn (PageNode $node): bool => ! $filtered && $node->children !== []) !== [],
            'collapsed' => $collapsed,
            'deleted' => array_map(static fn (DeletedPage $page): array => [
                'title' => $page->title,
                'path' => $page->formerPath->value,
                'deletedAt' => $page->deletedAt->settings(['locale' => $locale])->isoFormat('D MMMM YYYY'),
                'parentDeleted' => $page->parentDeleted,
                'restoreUrl' => PageLinks::restore($page->id),
            ], $deleted->pages),
            'treeScript' => LauncherAssetController::url('pages.js'),
            'keepDays' => (int) config('made-cms-package.pages.keep_deleted_days', 30),
        ], $overview->tree);
    }

    /**
     * How the site stands, in four cards counted over every page: the live pages with how many the menu holds, the
     * pages with something to publish, the pages that ask for attention with why, and the hidden pages.
     *
     * @return list<array{count: int, text: string, sub: string, tone: string|null}>
     */
    private static function cards(PagesOverview $overview, string $locale): array
    {
        $text = static fn (string $key, array $replace = []): string => (string) __('made-cms-package::pages.index.state.'.$key, $replace, $locale);
        $count = static fn (string $key, int $number, array $replace = []): string => trans_choice('made-cms-package::pages.index.state.'.$key, $number, ['count' => $number, ...$replace], $locale);
        $live = $overview->count(PageFilter::Live);
        $drafts = $overview->inFilter(PageFilter::Draft);
        $flagged = $overview->count(PageFilter::Attention);
        $hidden = $overview->inFilter(PageFilter::Hidden);
        $reasons = array_map(static fn (AttentionReason $reason): string => $text('reasons.'.$reason->value), $overview->attention->reasons());

        return [
            ['count' => $live, 'text' => $count('live', $live), 'sub' => $text('in_menu', ['count' => $overview->inSiteMenu]), 'tone' => 'nadruk'],
            ['count' => count($drafts), 'text' => $text('drafts'), 'sub' => $drafts === [] ? $text('drafts_none') : self::titles($drafts, $locale), 'tone' => null],
            ['count' => $flagged, 'text' => $count('attention', $flagged), 'sub' => $reasons === [] ? $text('attention_none') : Words::list($reasons, (string) __('made-cms-package::media.and', [], $locale)), 'tone' => $flagged > 0 ? 'aandacht' : null],
            ['count' => count($hidden), 'text' => $text('hidden'), 'sub' => $hidden === [] ? $text('hidden_none') : $text('hidden_names', ['names' => self::titles($hidden, $locale)]), 'tone' => null],
        ];
    }

    /**
     * The names of pages in one phrase, three at most and then how many others: "Over ons, Jeugd, Team en 2 andere".
     *
     * @param  list<PageNode>  $pages
     */
    private static function titles(array $pages, string $locale): string
    {
        $titles = array_map(static fn (PageNode $page): string => $page->title, array_slice($pages, 0, 3));
        $others = count($pages) - count($titles);

        if ($others > 0) {
            $titles[] = trans_choice('made-cms-package::pages.index.state.others', $others, ['count' => $others], $locale);
        }

        return Words::list($titles, (string) __('made-cms-package::media.and', [], $locale));
    }

    /**
     * What pages.js needs to move a page, as JSON on the tree: the token for its requests, how deep it hangs a page and
     * the texts it fills in.
     *
     * @return array{csrf_token: string, depth: int, texts: array<string, string>}
     */
    private static function tree(string $locale): array
    {
        /** @var array<string, string> $texts */
        $texts = __('made-cms-package::pages.tree.texts', [], $locale);

        return [
            'csrf_token' => (string) csrf_token(),
            'depth' => self::TREE_DEPTH,
            'texts' => $texts,
        ];
    }

    /**
     * A row of the tree. Unless a search or filter shows a part, a page with pages under it gets the button that
     * collapses them and says how many pages hang under it and how many of those ask for attention, every level
     * counted; a page under another shows the last part of its address. A tree that starts collapsed hides every
     * page under another.
     *
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    private static function row(PageNode $node, PagesOverview $overview, array $names, bool $collapsed, string $locale): array
    {
        $filtered = $overview->search->isFiltered();
        $below = $filtered ? [] : $node->below();
        $flagged = count(array_filter($below, static fn (PageNode $page): bool => ! $overview->attention->of($page->id)->isEmpty()));
        $path = $node->path?->value;
        $text = static fn (string $key): string => (string) __('made-cms-package::pages.tree.'.$key, ['title' => $node->title], $locale);

        return [
            'id' => $node->id,
            'parentId' => $node->parentId,
            'home' => $node->path?->isHome() ?? false,
            'moveUrl' => PageLinks::move($node->id),
            'title' => $node->title,
            'path' => $path,
            'shortPath' => $path !== null && $node->depth > 0 && ! $filtered ? '…/'.Str::afterLast($path, '/') : $path,
            'state' => PageState::of($node->status, $node->hidden)->value,
            'live' => $node->status === PageStatus::Published,
            'match' => $overview->matches($node->id),
            'attention' => ! $overview->attention->of($node->id)->isEmpty(),
            'note' => self::note($node, $overview->attention->of($node->id), $locale),
            'modified' => self::modified($node, $names, $locale),
            'depth' => $node->depth,
            'parent' => $below !== [],
            'collapsed' => $collapsed && $below !== [],
            'hidden' => $collapsed && $node->depth > 0,
            'below' => $below === [] ? null : trans_choice('made-cms-package::pages.tree.below', count($below), ['count' => count($below)], $locale),
            'attentionBelow' => $flagged === 0 ? null : trans_choice('made-cms-package::pages.tree.attention_below', $flagged, ['count' => $flagged], $locale),
            'expand' => $text('expand'),
            'collapse' => $text('collapse'),
            'showUrl' => PageLinks::show($node->id),
            'editUrl' => PageLinks::edit($node->id),
        ];
    }

    /**
     * What still needs doing on a page, in a few words: first what it asks for attention, then what the pill leaves
     * out. A draft of a published page says since when, unless it is open too long, which its point of attention
     * says with the days; a hidden page is out of the menu and the sitemap, and a draft that is hidden stays hidden
     * once it is published.
     */
    private static function note(PageNode $node, PageAttention $attention, string $locale): string
    {
        $published = $node->status === PageStatus::Published;
        $text = static fn (string $key, array $replace = []): string => (string) __('made-cms-package::pages.'.$key, $replace, $locale);
        $notes = array_map(
            static fn (AttentionItem $item): string => trans_choice(
                'made-cms-package::pages.show.attention.reasons.'.$item->reason->value.'.short',
                (int) ($item->details['count'] ?? 1),
                $item->details,
                $locale,
            ),
            $attention->items,
        );
        $stale = array_filter($attention->items, static fn (AttentionItem $item): bool => $item->reason === AttentionReason::StaleDraft) !== [];

        if (! $published) {
            $notes[] = $text($node->isEmpty ? 'notes.empty' : 'notes.unpublished');
        } elseif ($node->hasDraft && ! $stale) {
            $notes[] = $node->draftStartedAt === null
                ? $text('notes.draft_changes')
                : $text('notes.draft_since', ['day' => Day::of($node->draftStartedAt, $locale)]);
        }

        if ($node->hidden) {
            $notes[] = $text($published ? 'notes.unlisted' : 'notes.hidden');
        } elseif (! $node->inMenu) {
            $notes[] = $text('notes.out_of_menu');
        }

        return implode(', ', $notes);
    }

    /**
     * When the page changed last, with who did it when that is known: "20 okt · Menno".
     *
     * @param  array<int, string>  $names
     */
    private static function modified(PageNode $node, array $names, string $locale): string
    {
        $day = Day::of($node->updatedAt, $locale);
        $name = $node->updatedBy === null ? null : ($names[$node->updatedBy] ?? null);

        return $name === null ? $day : (string) __('made-cms-package::pages.index.modified_by', ['day' => $day, 'name' => $name], $locale);
    }
}
