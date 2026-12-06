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
use Made\CmsPackage\Content\Data\Menu as SiteMenu;
use Made\CmsPackage\Content\Data\PageAttention;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagesOverview;
use Made\CmsPackage\Content\Data\TagSummary;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\PageFilter;
use Made\CmsPackage\Content\Enums\PageState;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\PageTypes\PageTypes;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\Menu;
use Made\CmsPackage\Http\Cms\PageFilterBar;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Cms\PagesAddress;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Cms\TagOptions;
use Made\CmsPackage\Http\Cms\Words;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Support\Locale;

/**
 * The pages screen (design 15.1, the blocks of 5.1): a block per menu of the site and one with the pages in no menu, and
 * the deleted pages that can be restored. The block of the main menu holds the whole tree; a search or filter shows one
 * flat list of what it finds over the whole site instead (5.4), which moves nothing.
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
     * The block of the pages in no menu; no key of a menu, so no fragment a menu of the site could take.
     */
    public const string NO_MENU = 'made-cms-geen-menu';

    /**
     * The key of the block of the pages in no menu: with an underscore, which no key of a menu holds
     * (StripTypes::KEY_PATTERN), so its rows never share a fragment with the rows of a menu.
     */
    public const string NONE = 'geen_menu';

    /**
     * The list of what a search or filter finds, which stands instead of the blocks.
     */
    public const string FOUND = 'made-cms-gevonden';

    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  array<int, string>  $names  the names of the editors who changed the pages last, by id (NameEditors)
     * @param  Menus  $menus  the menus the site names next to the main menu
     * @param  PageTypes  $types  the page types of the site, the options of the list Soort
     * @param  array{menu: string, change: string, title: string}|null  $changed  the menu a page came in or went out of right before
     * @param  array{block: string, title: string, tags: list<string>}|null  $tagged  the row that saved the tags of its page right before
     */
    public static function make(Editor $editor, array $screens, PagesOverview $overview, array $names, DeletedPages $deleted, Menus $menus, PageTypes $types, ?array $changed = null, ?array $tagged = null): Response
    {
        $locale = Locale::launcher();
        $pages = $overview->tree->flatten();
        $filtered = $overview->search->isFiltered();
        $collapsed = ! $filtered && count($pages) >= self::COLLAPSE_FROM;
        $menuNames = self::menuNames($menus);
        $tree = $filtered ? [] : array_map(static fn (PageNode $node): array => self::row($node, $overview, $names, $collapsed, $menuNames, $locale), $pages);
        $taggedNotice = $tagged === null ? null : trans_choice('made-cms-package::pages.tags.saved', count($tagged['tags']), [
            'title' => $tagged['title'],
            'tags' => Words::list($tagged['tags'], (string) __('made-cms-package::media.and', [], $locale)),
        ], $locale);

        return Shell::respond('made-cms-package-launcher::cms.pages.index', $editor, $screens, Screen::Pages, [
            'screen' => Screen::Pages,
            'createUrl' => PageLinks::create(),
            'cards' => $overview->tree->isEmpty() ? [] : self::cards($overview, $locale),
            'indexUrl' => PageLinks::index(),
            'newsUrl' => in_array(Screen::News, $screens, true) ? Menu::url(Screen::News) : null,
            'search' => $overview->search->text,
            'filterBar' => PageFilterBar::of($overview, $menus, $types, $locale),
            // The address of what the screen shows, as the server reads it, for pages.js to put in the address bar.
            'address' => PagesAddress::url($overview->search),
            // The search goes along in the window of the tags of a row, apart from the tags of its page.
            'screenFields' => PagesAddress::fields($overview->search),
            'tree' => self::tree($locale),
            'expandAll' => (string) __('made-cms-package::pages.tree.expand_all', [], $locale),
            'collapseAll' => (string) __('made-cms-package::pages.tree.collapse_all', [], $locale),
            'collapsible' => ! $filtered && array_filter($pages, static fn (PageNode $node): bool => $node->children !== []) !== [],
            'collapsed' => $collapsed,
            'blocks' => $filtered || $pages === [] ? [] : self::blocks($overview, $tree, $menus, $names, $changed, $tagged === null ? null : [$tagged['block'], (string) $taggedNotice], $locale),
            'foundList' => $filtered ? self::found($overview, $menuNames, $names, $locale) : null,
            // The list of what a search finds has no blocks: the notice of its window stands above it.
            'taggedNotice' => $filtered ? $taggedNotice : null,
            'tagOptions' => TagOptions::of($overview->tags->all(), $locale),
            'tagMake' => (string) __('made-cms-package::pages.tags.make', [], $locale),
            'tagsUrl' => PageLinks::tagsScreen(),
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
     * The blocks of the screen: the main menu with the whole tree, each menu the site names next to it as a flat list in
     * its own order, and the pages in no menu at any level, in the order of the tree, when there are any.
     *
     * @param  list<array<string, mixed>>  $tree  the rows of the tree
     * @param  array<int, string>  $names
     * @param  array{menu: string, change: string, title: string}|null  $changed
     * @param  array{0: string, 1: string}|null  $tagged  the block whose row saved its tags right before, and what it says
     * @return list<array<string, mixed>>
     */
    private static function blocks(PagesOverview $overview, array $tree, Menus $menus, array $names, ?array $changed, ?array $tagged, string $locale): array
    {
        $text = static fn (string $key, array $replace = []): string => (string) __('made-cms-package::pages.menus.'.$key, $replace, $locale);
        $menuNames = self::menuNames($menus);
        $pages = $overview->tree->flatten();
        $main = array_filter($pages, static fn (PageNode $node): bool => $node->inMenu);
        $blocks = [self::block(Menus::MAIN, PageRedirect::menuBlock(Menus::MAIN), $text('main'), count($main), $text('hints.main'), self::TREE_DEPTH, $tree, $locale)];

        foreach ($menus->all() as $menu) {
            $listed = $overview->tree->listed($overview->menus->pagesIn($menu->key))->roots;
            $rows = array_map(static fn (PageNode $node): array => self::flatRow($node, $overview, $names, $locale, $menu->key, $menu, self::menuNote($node, $overview, $menuNames, $menu->key, $locale)), $listed);
            $listedIds = array_map(static fn (PageNode $node): int => $node->id, $listed);
            $options = array_values(array_filter($pages, static fn (PageNode $node): bool => ! in_array($node->id, $listedIds, true)));

            $blocks[] = [
                ...self::block($menu->key, PageRedirect::menuBlock($menu->key), $menu->name, count($rows), $text('hints.other'), 1, $rows, $locale),
                'empty' => $text('empty', ['menu' => $menu->name]),
                'notice' => $changed !== null && $changed['menu'] === $menu->key
                    ? $text($changed['change'], ['title' => $changed['title'], 'menu' => $menu->name])
                    : null,
                'add' => [
                    'url' => PageLinks::addToMenu($menu->key),
                    'errors' => PageRedirect::menuErrors($menu->key),
                    'field' => 'made-cms-menu-pagina-'.$menu->key,
                    'label' => $text('add_label', ['menu' => $menu->name]),
                    'none' => $options === [] ? $text('add_none', ['menu' => $menu->name]) : null,
                    'options' => array_map(static fn (PageNode $node): array => [
                        'id' => $node->id,
                        'label' => str_repeat('– ', $node->depth).$node->title,
                    ], $options),
                ],
                'moved' => $text('moved', ['menu' => $menu->name]),
            ];
        }

        $none = array_values(array_filter($pages, static fn (PageNode $node): bool => ! $node->inMenu && ! $overview->menus->holds($node->id)));

        if ($none !== []) {
            $rows = array_map(static fn (PageNode $node): array => self::flatRow($node, $overview, $names, $locale, self::NONE), $none);
            $blocks[] = self::block(self::NONE, self::NO_MENU, $text('none'), count($rows), $text('hints.none'), 0, $rows, $locale);
        }

        if ($tagged === null) {
            return $blocks;
        }

        return array_map(static fn (array $block): array => $block['key'] === $tagged[0] ? [...$block, 'notice' => $block['notice'] ?? $tagged[1]] : $block, $blocks);
    }

    /**
     * What a search or filter finds, as one flat list over the whole site in the order of the tree: every row with its
     * whole address and the menus it is in, in the block of the main menu for the window of its tags.
     *
     * @param  array<string, string>  $menuNames
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    private static function found(PagesOverview $overview, array $menuNames, array $names, string $locale): array
    {
        $rows = array_map(
            static fn (PageNode $node): array => self::flatRow($node, $overview, $names, $locale, Menus::MAIN, null, self::foundMenus($node, $overview, $menuNames, $locale)),
            $overview->found,
        );

        return self::block(
            'found',
            self::FOUND,
            (string) __('made-cms-package::pages.filters.found', [], $locale),
            count($rows),
            (string) __('made-cms-package::pages.filters.found_hint', [], $locale),
            0,
            $rows,
            $locale,
        );
    }

    /**
     * The menus a page in the list of what a search finds is in: "in het hoofdmenu en Footermenu", or "in geen menu".
     *
     * @param  array<string, string>  $menuNames
     */
    private static function foundMenus(PageNode $node, PagesOverview $overview, array $menuNames, string $locale): string
    {
        $menus = array_values(array_map(
            static fn (string $key): string => $menuNames[$key],
            array_filter($overview->menus->menusOf($node->id), static fn (string $key): bool => isset($menuNames[$key])),
        ));

        if ($node->inMenu) {
            array_unshift($menus, (string) __('made-cms-package::pages.menus.main_in_text', [], $locale));
        }

        return $menus === []
            ? (string) __('made-cms-package::pages.menus.notes.none', [], $locale)
            : (string) __('made-cms-package::pages.menus.notes.in', ['menus' => Words::list($menus, (string) __('made-cms-package::media.and', [], $locale))], $locale);
    }

    /**
     * What every block holds: its key, its fragment, its name with how many pages are in it, what it is for, how many
     * levels its list moves a page in (0 for none) and its rows.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private static function block(string $key, string $id, string $name, int $count, string $hint, int $levels, array $rows, string $locale): array
    {
        return [
            'key' => $key,
            'id' => $id,
            'name' => $name,
            'count' => $count,
            'pages' => trans_choice('made-cms-package::pages.menus.pages', $count, [], $locale),
            'hint' => $hint,
            'levels' => $levels,
            'rows' => $rows,
            'empty' => null,
            'notice' => null,
            'add' => null,
            'moved' => null,
        ];
    }

    /**
     * The names of the menus by key, the main menu first, in the order of the config.
     *
     * @return array<string, string>
     */
    private static function menuNames(Menus $menus): array
    {
        $names = [];

        foreach ($menus->all() as $menu) {
            $names[$menu->key] = $menu->name;
        }

        return $names;
    }

    /**
     * Which menus a page is in, by its address: in the tree whether it is in the main menu and which others hold it,
     * in the list of another menu which other menus hold it too.
     *
     * @param  array<string, string>  $menuNames
     */
    private static function menuNote(PageNode $node, PagesOverview $overview, array $menuNames, ?string $in, string $locale): ?string
    {
        $text = static fn (string $key, array $replace = []): string => (string) __('made-cms-package::pages.menus.notes.'.$key, $replace, $locale);
        $and = (string) __('made-cms-package::media.and', [], $locale);
        $others = array_values(array_map(
            static fn (string $key): string => $menuNames[$key],
            array_filter($overview->menus->menusOf($node->id), static fn (string $key): bool => $key !== $in && isset($menuNames[$key])),
        ));

        if ($in === null) {
            return match (true) {
                $node->inMenu => $others === [] ? null : $text('also', ['menus' => Words::list($others, $and)]),
                $others === [] => $text('not_main'),
                default => $text('not_main_but', ['menus' => Words::list($others, $and)]),
            };
        }

        if ($node->inMenu) {
            array_unshift($others, (string) __('made-cms-package::pages.menus.main_in_text', [], $locale));
        }

        return $others === [] ? null : $text('also', ['menus' => Words::list($others, $and)]);
    }

    /**
     * A row of the tree. A page with pages under it gets the button that collapses them and says how many pages hang
     * under it and how many of those ask for attention, every level counted; a page under another shows the last part
     * of its address. A tree that starts collapsed hides every page under another.
     *
     * @param  array<int, string>  $names
     * @param  array<string, string>  $menuNames
     * @return array<string, mixed>
     */
    private static function row(PageNode $node, PagesOverview $overview, array $names, bool $collapsed, array $menuNames, string $locale): array
    {
        $below = $node->below();
        $flagged = count(array_filter($below, static fn (PageNode $page): bool => ! $overview->attention->of($page->id)->isEmpty()));
        $path = $node->path?->value;
        $home = $node->path?->isHome() ?? false;
        $text = static fn (string $key): string => (string) __('made-cms-package::pages.tree.'.$key, ['title' => $node->title], $locale);

        return [
            ...self::common($node, $overview, $names, Menus::MAIN, $locale),
            'tree' => true,
            'parentId' => $node->parentId,
            'home' => $home,
            'grip' => ! $home,
            'moveUrl' => $home ? null : PageLinks::move($node->id),
            'moves' => $home ? [] : self::moves($node, ['up', 'down', 'indent', 'outdent'], $text('group'), $locale),
            'shortPath' => $path !== null && $node->depth > 0 ? '…/'.Str::afterLast($path, '/') : $path,
            'menuNote' => self::menuNote($node, $overview, $menuNames, null, $locale),
            'depth' => $node->depth,
            'parent' => $below !== [],
            'collapsed' => $collapsed && $below !== [],
            'hidden' => $collapsed && $node->depth > 0,
            'below' => $below === [] ? null : trans_choice('made-cms-package::pages.tree.below', count($below), ['count' => count($below)], $locale),
            'attentionBelow' => $flagged === 0 ? null : trans_choice('made-cms-package::pages.tree.attention_below', $flagged, ['count' => $flagged], $locale),
            'expand' => $text('expand'),
            'collapse' => $text('collapse'),
        ];
    }

    /**
     * A row of a flat list: a menu next to the main menu, with its grip, its buttons and "Uit het menu", or the pages in
     * no menu and what a search finds, which move nothing. It shows the whole address.
     *
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    private static function flatRow(PageNode $node, PagesOverview $overview, array $names, string $locale, string $block, ?SiteMenu $menu = null, ?string $menuNote = null): array
    {
        $replace = ['title' => $node->title, 'menu' => $menu?->name];

        return [
            ...self::common($node, $overview, $names, $block, $locale),
            'tree' => false,
            'parentId' => null,
            'home' => false,
            'grip' => $menu !== null,
            'moveUrl' => $menu === null ? null : PageLinks::moveInMenu($node->id, $menu->key),
            'moves' => $menu === null ? [] : self::moves($node, ['up', 'down'], (string) __('made-cms-package::pages.menus.group', $replace, $locale), $locale),
            'shortPath' => $node->path?->value,
            'menuNote' => $menuNote,
            'depth' => 0,
            'parent' => false,
            'collapsed' => false,
            'hidden' => false,
            'below' => null,
            'attentionBelow' => null,
            'removeUrl' => $menu === null ? null : PageLinks::removeFromMenu($node->id, $menu->key),
            'remove' => (string) __('made-cms-package::pages.menus.remove', [], $locale),
            'removeLabel' => (string) __('made-cms-package::pages.menus.remove_label', $replace, $locale),
        ];
    }

    /**
     * What a row of every list shows of its page, in the block with this key.
     *
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    private static function common(PageNode $node, PagesOverview $overview, array $names, string $block, string $locale): array
    {
        return [
            'id' => $node->id,
            'rowId' => PageRedirect::row($block, $node->id),
            'tags' => self::tags($node, $overview, $block, $locale),
            'title' => $node->title,
            'path' => $node->path?->value,
            'state' => PageState::of($node->status, $node->hidden)->value,
            'live' => $node->status === PageStatus::Published,
            'attention' => ! $overview->attention->of($node->id)->isEmpty(),
            'note' => self::note($node, $overview->attention->of($node->id), $locale),
            'modified' => self::modified($node, $names, $locale),
            'showUrl' => PageLinks::show($node->id),
            'editUrl' => PageLinks::edit($node->id),
            'removeUrl' => null,
            'remove' => null,
            'removeLabel' => null,
        ];
    }

    /**
     * The tags of a row: the first two in the order of their names, each a link that adds it to the search or takes it
     * away when it is on (design 5.4), how many more with their names for a screen reader, and its window, a plain form
     * that saves them (SavePageTagsRequest) with the tags of the page ticked.
     *
     * @return array<string, mixed>
     */
    private static function tags(PageNode $node, PagesOverview $overview, string $block, string $locale): array
    {
        $tags = $overview->tags->of($node->id);
        $names = array_map(static fn (TagSummary $tag): string => $tag->name, $tags);
        $more = array_slice($names, 2);
        $search = $overview->search;

        return [
            'shown' => array_map(static fn (TagSummary $tag): array => [
                'id' => PageRedirect::row($block, $node->id).'-tag-'.$tag->id,
                'name' => $tag->name,
                'url' => PagesAddress::withTag($search, $tag->id),
                'on' => in_array($tag->id, $search->tags, true),
                'title' => (string) __('made-cms-package::pages.tags.'.(in_array($tag->id, $search->tags, true) ? 'unfilter' : 'filter'), ['tag' => $tag->name], $locale),
            ], array_slice($tags, 0, 2)),
            'more' => count($more),
            'moreText' => $more === [] ? null : trans_choice('made-cms-package::pages.tags.more', count($more), [
                'count' => count($more),
                'names' => Words::list($more, (string) __('made-cms-package::media.and', [], $locale)),
            ], $locale),
            'add' => (string) __('made-cms-package::pages.tags.'.($tags === [] ? 'add' : 'add_more'), [], $locale),
            'label' => (string) __('made-cms-package::pages.tags.label', ['title' => $node->title], $locale),
            'url' => PageLinks::tags($node->id),
            'block' => $block,
            'field' => 'made-cms-tag-'.$block.'-'.$node->id,
            'errors' => PageRedirect::tagErrors($block, $node->id),
            'ticked' => TagOptions::of($tags, $locale, array_map(static fn (TagSummary $tag): int => $tag->id, $tags)),
        ];
    }

    /**
     * The buttons that move a page, with the label of their group and of each.
     *
     * @param  list<string>  $directions
     * @return array{label: string, buttons: list<array{to: string, label: string}>}
     */
    private static function moves(PageNode $node, array $directions, string $label, string $locale): array
    {
        return [
            'label' => $label,
            'buttons' => array_map(static fn (string $to): array => [
                'to' => $to,
                'label' => (string) __('made-cms-package::pages.tree.'.$to, ['title' => $node->title], $locale),
            ], $directions),
        ];
    }

    /**
     * What still needs doing on a page, in a few words: first what it asks for attention, then what the pill leaves
     * out. A draft of a published page says since when, unless it is open too long, which its point of attention
     * says with the days; a hidden page is out of the menus and the sitemap, and a draft that is hidden stays hidden
     * once it is published. Which menus hold a page stands by its address (menuNote()).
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
