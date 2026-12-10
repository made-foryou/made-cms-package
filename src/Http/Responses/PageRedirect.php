<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Data\ForwardedAddress;
use Made\CmsPackage\Content\Data\RemovedPage;
use Made\CmsPackage\Content\Data\RestoredPage;
use Made\CmsPackage\Content\Data\RestoredVersion;
use Made\CmsPackage\Content\Data\TaggedPage;
use Made\CmsPackage\Content\Data\UpdatedPage;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Cms\PageScreen;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Support\Locale;

/**
 * Where the pages screen goes after a change, with the notice the next page shows.
 */
final class PageRedirect
{
    /** The card "De basis" on the screen of a page, where a refusal of "Toch nu publiceren" goes back to. */
    public const string BASICS = 'made-cms-basis';

    /** The card "Hoe Google hem ziet" on the screen of a page, where saving it and a refusal go back to. */
    public const string GOOGLE = 'made-cms-google';

    /** The card "Hoe je link gedeeld wordt" on the screen of a page, where saving it and a refusal go back to. */
    public const string SHARE = 'made-cms-share';

    /** The block of the deleted pages or articles low on the pages and news screen, where a refused restore goes back. */
    public const string DELETED = 'made-cms-verwijderd';

    /** The flash that makes the page show once that it is ready, right after the wizard. */
    private const string CREATED = 'made-cms-package.page_created';

    /** The flash that makes the card "De basis" say once that the address the page left sends its visitors on. */
    private const string MOVED = 'made-cms-package.page_moved';

    /** The flash that makes the card "Hoe Google hem ziet" say once that it is saved. */
    private const string META_SAVED = 'made-cms-package.page_meta_saved';

    /** The flash that makes the card "Hoe je link gedeeld wordt" say once that it is saved. */
    private const string SHARE_SAVED = 'made-cms-package.page_share_saved';

    /** The card "Wat er eerder gebeurde" on the screen of a page, where putting a version back goes back to. */
    public const string VERSIONS = 'made-cms-versies';

    /** The flash that makes the card "Wat er eerder gebeurde" say once what putting a version back did. */
    private const string VERSION_RESTORED = 'made-cms-package.page_version_restored';

    /** The flash that makes the block of a menu on the pages screen say once which page came in or went out. */
    private const string MENU_CHANGED = 'made-cms-package.menu_changed';

    /** The flash that makes the pages screen say once which tags a page has now. */
    private const string TAGS_SAVED = 'made-cms-package.tags_saved';

    public static function created(Page $page): RedirectResponse
    {
        return redirect()->route('made-cms-package.pages.show', ['page' => $page->id])->with(self::CREATED, $page->id);
    }

    public static function justCreated(Request $request, Page $page): bool
    {
        return $request->hasSession() && $request->session()->get(self::CREATED) === $page->id;
    }

    /**
     * Back to the page after its basics were saved. When a published page got another address, back to the card "De
     * basis", which says once where the address it left sends its visitors now: the notice of the screen stands at
     * the top, out of sight.
     */
    public static function saved(UpdatedPage $updated): RedirectResponse
    {
        $page = $updated->page;
        $redirect = redirect()->route('made-cms-package.pages.show', ['page' => $page->id]);

        return self::withMove($redirect, $updated)?->withFragment(self::BASICS)
            ?? $redirect->with(Shell::NOTICE, ['text' => 'saved', 'title' => $page->title]);
    }

    /**
     * The redirect with the note that makes the card "De basis" of a page or an article say once where the address it
     * left sends its visitors now (justMoved()); null when the basics kept its address or it was not published.
     */
    public static function withMove(RedirectResponse $redirect, UpdatedPage $updated): ?RedirectResponse
    {
        $page = $updated->page;
        $own = array_values(array_filter($updated->forwarded, static fn (ForwardedAddress $address): bool => $address->pageId === $page->id));

        if ($own === []) {
            return null;
        }

        return $redirect->with(self::MOVED, [
            'page' => $page->id,
            'from' => $own[0]->from->value,
            'to' => $own[0]->to->value,
            'under' => count($updated->forwarded) - 1,
        ]);
    }

    /**
     * The address the page left and where it is now, with the number of pages under it that left one too, when its
     * basics moved it right before; null otherwise.
     *
     * @return array{from: string, to: string, under: int}|null
     */
    public static function justMoved(Request $request, Page $page): ?array
    {
        $moved = $request->hasSession() ? $request->session()->get(self::MOVED) : null;

        if (! is_array($moved) || ($moved['page'] ?? null) !== $page->id || ! is_string($moved['from'] ?? null) || ! is_string($moved['to'] ?? null) || ! is_int($moved['under'] ?? null)) {
            return null;
        }

        return ['from' => $moved['from'], 'to' => $moved['to'], 'under' => $moved['under']];
    }

    /**
     * Back to the card on the screen of the page or the article, which says it is saved: the notice of the screen
     * stands at the top, out of sight.
     */
    public static function metaSaved(Page $page): RedirectResponse
    {
        return redirect()->route(PageScreen::route($page), ['page' => $page->id])
            ->withFragment(self::GOOGLE)
            ->with(self::META_SAVED, $page->id);
    }

    public static function justSavedMeta(Request $request, Page $page): bool
    {
        return $request->hasSession() && $request->session()->get(self::META_SAVED) === $page->id;
    }

    /**
     * Back to the card of the share image on the screen of the page or the article, which says it is saved.
     */
    public static function shareSaved(Page $page): RedirectResponse
    {
        return redirect()->route(PageScreen::route($page), ['page' => $page->id])
            ->withFragment(self::SHARE)
            ->with(self::SHARE_SAVED, $page->id);
    }

    public static function justSavedShare(Request $request, Page $page): bool
    {
        return $request->hasSession() && $request->session()->get(self::SHARE_SAVED) === $page->id;
    }

    /**
     * Back to the card on the screen of the page or the article, which says what putting the version back did and leads
     * to the edit shell to look at it.
     */
    public static function versionRestored(Page $page, RestoredVersion $restored): RedirectResponse
    {
        return redirect()->route(PageScreen::route($page), ['page' => $page->id])
            ->withFragment(self::VERSIONS)
            ->with(self::VERSION_RESTORED, [
                'page' => $page->id,
                'number' => $restored->number,
                'replaced' => $restored->replacedDraft,
                'draft' => $restored->draft,
            ]);
    }

    public static function justRestoredVersion(Request $request, Page $page): ?RestoredVersion
    {
        $flash = $request->hasSession() ? $request->session()->get(self::VERSION_RESTORED) : null;

        if (! is_array($flash) || ($flash['page'] ?? null) !== $page->id || ! is_int($flash['number'] ?? null)) {
            return null;
        }

        return new RestoredVersion($flash['number'], ($flash['replaced'] ?? false) === true, ($flash['draft'] ?? false) === true);
    }

    /**
     * The block of a menu on the pages screen, where putting a page in that menu and taking one out go back to.
     */
    public static function menuBlock(string $menu): string
    {
        return 'made-cms-blok-'.$menu;
    }

    /**
     * The error bag of "Pagina toevoegen" in the block of a menu, so only that block shows a refusal.
     */
    public static function menuErrors(string $menu): string
    {
        return 'menu-'.$menu;
    }

    /**
     * Back to the block of the menu, which says once that the page is in it now.
     */
    public static function putInMenu(Page $page, string $menu): RedirectResponse
    {
        return self::menuChanged($page, $menu, 'added');
    }

    /**
     * Back to the block of the menu, which says once that the page is out of it.
     */
    public static function takenOutOfMenu(Page $page, string $menu): RedirectResponse
    {
        return self::menuChanged($page, $menu, 'removed');
    }

    /**
     * The menu whose block says what changed right before, the change (added or removed) and the name of the page;
     * null when nothing changed.
     *
     * @return array{menu: string, change: string, title: string}|null
     */
    public static function justChangedMenu(Request $request): ?array
    {
        $flash = $request->hasSession() ? $request->session()->get(self::MENU_CHANGED) : null;

        if (! is_array($flash) || ! is_string($flash['menu'] ?? null) || ! in_array($flash['change'] ?? null, ['added', 'removed'], true) || ! is_string($flash['title'] ?? null)) {
            return null;
        }

        return ['menu' => $flash['menu'], 'change' => $flash['change'], 'title' => $flash['title']];
    }

    /**
     * The row of a page in a block of the pages screen (in the list of what a search finds the block of the main
     * menu), where saving its tags goes back to.
     */
    public static function row(string $block, int $pageId): string
    {
        return 'made-cms-rij-'.$block.'-'.$pageId;
    }

    /**
     * The error bag of the window with the tags of a row, so only that window shows a refusal.
     */
    public static function tagErrors(string $block, int $pageId): string
    {
        return 'tags-'.$block.'-'.$pageId;
    }

    /**
     * Back to the row of the page on the pages screen, with its search, which says once which tags the page has now.
     * The address is absolute, so a redirect never puts the base path of an app in a subdirectory in front twice.
     *
     * @param  array<string, string|list<string>>  $query  the search of the screen (PagesAddress)
     */
    public static function tagsSaved(TaggedPage $tagged, string $block, array $query): RedirectResponse
    {
        return redirect()->to(route('made-cms-package.screens.pages').($query === [] ? '' : '?'.PageLinks::query($query)))
            ->withFragment(self::row($block, $tagged->page->id))
            ->with(self::TAGS_SAVED, ['block' => $block, 'title' => $tagged->page->title, 'tags' => $tagged->tags]);
    }

    /**
     * The block whose row saved its tags right before, the name of the page and its tags now; null when none did.
     *
     * @return array{block: string, title: string, tags: list<string>}|null
     */
    public static function justSavedTags(Request $request): ?array
    {
        $flash = $request->hasSession() ? $request->session()->get(self::TAGS_SAVED) : null;

        if (! is_array($flash) || ! is_string($flash['block'] ?? null) || ! is_string($flash['title'] ?? null) || ! is_array($flash['tags'] ?? null)) {
            return null;
        }

        return [
            'block' => $flash['block'],
            'title' => $flash['title'],
            'tags' => array_values(array_filter($flash['tags'], is_string(...))),
        ];
    }

    public static function published(Page $page): RedirectResponse
    {
        return redirect()->route('made-cms-package.pages.show', ['page' => $page->id])
            ->with(Shell::NOTICE, ['text' => 'published', 'title' => $page->title]);
    }

    public static function visibilityChanged(Page $page): RedirectResponse
    {
        return redirect()->route('made-cms-package.pages.show', ['page' => $page->id])
            ->with(Shell::NOTICE, ['text' => $page->hidden ? 'hidden' : 'shown', 'title' => $page->title]);
    }

    /**
     * Opens the copy of a page on its screen, with a notice in the words of that screen that names the page it was
     * copied from.
     */
    public static function duplicated(Page $copy, Page $origin): RedirectResponse
    {
        return redirect()->route(PageScreen::route($copy), ['page' => $copy->id])
            ->with(Shell::NOTICE, [
                'text' => 'duplicated',
                'screen' => PageScreen::of($copy)->value,
                'title' => Emphasis::plain($copy->title),
                'origin' => Emphasis::plain($origin->title),
            ]);
    }

    /**
     * To the screen that listed the page, with a notice that says where its visitors go now and until when it can be
     * restored, with the way back.
     */
    public static function deleted(RemovedPage $removed): RedirectResponse
    {
        $page = $removed->page;
        $keepDays = (int) config('made-cms-package.pages.keep_deleted_days', 30);
        $until = CarbonImmutable::parse($page->deleted_at ?? now())->addDays($keepDays);

        return redirect()->route(PageScreen::index($page))
            ->with(Shell::NOTICE, [
                'text' => match (true) {
                    $removed->forwarded => 'deleted_forwarded',
                    $removed->destination !== null => 'deleted_moved',
                    $removed->path !== null && ArticleState::wasOnSite($page->status, $page->dated_at) => 'deleted_dead',
                    default => 'deleted',
                },
                'screen' => PageScreen::of($page)->value,
                'title' => Emphasis::plain($page->title),
                'path' => $removed->path?->value,
                'destination' => $removed->destination === null ? null : Emphasis::plain($removed->destination->title),
                'until' => Day::long($until, Locale::launcher()),
                'restore' => $page->id,
            ]);
    }

    /**
     * To the screen that lists the page, with a notice that names the page the links went to when it was removed:
     * they stay there.
     */
    public static function restored(RestoredPage $restored): RedirectResponse
    {
        return redirect()->route(PageScreen::index($restored->page))
            ->with(Shell::NOTICE, [
                'text' => $restored->formerDestination === null ? 'restored' : 'restored_forwarded',
                'screen' => PageScreen::of($restored->page)->value,
                'title' => Emphasis::plain($restored->page->title),
                'destination' => $restored->formerDestination === null ? null : Emphasis::plain($restored->formerDestination->title),
            ]);
    }

    private static function menuChanged(Page $page, string $menu, string $change): RedirectResponse
    {
        return redirect()->route('made-cms-package.screens.pages')
            ->withFragment(self::menuBlock($menu))
            ->with(self::MENU_CHANGED, ['menu' => $menu, 'change' => $change, 'title' => $page->title]);
    }
}
