<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\IncomingRedirect;
use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Data\Menu as SiteMenu;
use Made\CmsPackage\Content\Data\MenuPlace;
use Made\CmsPackage\Content\Data\OtherMenus;
use Made\CmsPackage\Content\Data\PageAttention;
use Made\CmsPackage\Content\Data\PageHistory;
use Made\CmsPackage\Content\Data\PageLinkOverview;
use Made\CmsPackage\Content\Data\PageMedia;
use Made\CmsPackage\Content\Data\PageMeta;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageReferences;
use Made\CmsPackage\Content\Data\PageRemoval;
use Made\CmsPackage\Content\Data\PageSummary;
use Made\CmsPackage\Content\Data\PageTags;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Data\ReferringPage;
use Made\CmsPackage\Content\Data\RestoredVersion;
use Made\CmsPackage\Content\Data\ShareImageDescription;
use Made\CmsPackage\Content\Data\TagSummary;
use Made\CmsPackage\Content\Enums\MenuPlaceReason;
use Made\CmsPackage\Content\Enums\PageState;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\PageTypes\PageType;
use Made\CmsPackage\Content\PageTypes\PageTypes;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\AddressHint;
use Made\CmsPackage\Http\Cms\AttentionCard;
use Made\CmsPackage\Http\Cms\CardWords;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\GoogleCard;
use Made\CmsPackage\Http\Cms\LinksAddress;
use Made\CmsPackage\Http\Cms\MediaDetails;
use Made\CmsPackage\Http\Cms\MediaLinks;
use Made\CmsPackage\Http\Cms\MissingAltLinks;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Cms\PageTypeName;
use Made\CmsPackage\Http\Cms\RemovalCard;
use Made\CmsPackage\Http\Cms\ShareCard;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Cms\SiteAddress;
use Made\CmsPackage\Http\Cms\StripsCard;
use Made\CmsPackage\Http\Cms\TagOptions;
use Made\CmsPackage\Http\Cms\VersionsCard;
use Made\CmsPackage\Http\Cms\Words;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * One page (design 15.2): what it asks for attention, its basics (name, address, place, menu flag and type), what is on
 * it, how Google sees it, how a shared link shows it (design 23), the pages under it, its versions and removing it, with
 * the page in short in the column "In het kort" beside the cards.
 */
final class ShowPageResponse
{
    /** The domains "links naar buiten" names before "en n andere". */
    private const int LINK_DOMAINS = 3;

    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  PageTree  $pages  every page of the site
     * @param  PageTree  $parents  the pages this page may lie under
     * @param  PageMeta  $meta  what the head of the page tells Google now (DescribePageMeta)
     * @param  CarbonImmutable|null  $googleSeen  the last day Googlebot fetched the page (FindGooglebotVisit)
     * @param  string  $fallbackTitle  the title in Google while the page has none of its own (MakeFallbackTitle)
     * @param  bool  $metaSaved  the card "Hoe Google hem ziet" was saved right before
     * @param  ShareImageDescription  $share  the image a shared link to the page shows now (DescribeShareImage)
     * @param  MediaFolder|null  $folder  the folder the picker and the upload field start in (MediaFolderMemory)
     * @param  bool  $shareSaved  the card "Hoe je link gedeeld wordt" was saved right before
     * @param  PageAttention  $attention  what the page asks for attention (ListPageAttention)
     * @param  PageTypes  $types  the page types of the site, to name the type of the page
     * @param  list<PageType>  $offeredTypes  the page types the page can get (ListOfferedPageTypes), to choose from in the basics
     * @param  PageSummary  $summary  the page in short (SummarizePage), for "Wat erop staat" and "In het kort"
     * @param  PageHistory  $history  the versions of the page (ListPageVersions), for "Wat er eerder gebeurde"
     * @param  RestoredVersion|null  $restored  what putting a version back did right before
     * @param  array<int, string>  $names  the names of the editors the summary and the versions name, by id (NameEditors)
     * @param  PageRemoval  $removal  what removing the page asks (DescribePageRemoval), with what points at it
     * @param  PageLinkOverview  $links  the links on the page and the redirects to it (DescribePageLinks)
     * @param  PagePath|null  $formerAddress  the newest address the page left that sends its visitors to it (FindFormerAddress)
     * @param  array{from: string, to: string, under: int}|null  $moved  where the basics moved the page right before
     * @param  Menus  $menus  the menus the site names next to the main menu, a switch each in the basics
     * @param  OtherMenus  $otherMenus  the pages in those menus (ListOtherMenus)
     * @param  PageTags  $tags  the tags of the site and of each page (ListPageTags), to tick in the basics
     * @param  string|null  $removalStep  the step of removing the page that is open (RemovalAddress); null for none
     * @param  int|string|null  $removalChoice  the destination chosen for its visitors: a page, RemovalAddress::NONE or null
     */
    public static function make(
        Editor $editor,
        array $screens,
        Page $page,
        PageTree $pages,
        PageTree $parents,
        PageMeta $meta,
        ?CarbonImmutable $googleSeen,
        string $fallbackTitle,
        bool $metaSaved,
        ShareImageDescription $share,
        ?MediaFolder $folder,
        bool $shareSaved,
        PageAttention $attention,
        PageTypes $types,
        array $offeredTypes,
        PageSummary $summary,
        PageHistory $history,
        ?RestoredVersion $restored,
        array $names,
        PageRemoval $removal,
        PageLinkOverview $links,
        ?PagePath $formerAddress,
        ?array $moved,
        Menus $menus,
        OtherMenus $otherMenus,
        PageTags $tags,
        ?string $removalStep = null,
        int|string|null $removalChoice = null,
    ): Response {
        $node = $pages->find($page->id);
        $path = $page->route?->path;
        $words = CardWords::page();

        return Shell::respond('made-cms-package-launcher::cms.pages.show', $editor, $screens, Screen::Pages, [
            'page' => [
                'title' => $page->title,
                'slug' => $page->slug,
                'path' => $path,
                'state' => PageState::of($page->status, $page->hidden)->value,
                'live' => $page->status === PageStatus::Published,
                'home' => $path === PagePath::HOME,
                'inMenu' => $page->in_menu,
                'hidden' => $page->hidden,
                'parentId' => $page->parent_id,
                'type' => $page->type,
                'typeKnown' => $page->type === null || $types->has($page->type),
            ],
            'types' => array_map(static fn (PageType $type): array => ['key' => $type->key(), 'label' => $type->label()], $offeredTypes),
            'address' => $path === null ? null : Site::host().($path === PagePath::HOME ? '' : $path),
            'viewUrl' => SiteAddress::of($page),
            'indexUrl' => PageLinks::index(),
            'editUrl' => PageLinks::edit($page),
            'updateUrl' => PageLinks::update($page),
            'duplicateUrl' => PageLinks::duplicate($page),
            'destroyUrl' => PageLinks::destroy($page),
            'visibilityUrl' => PageLinks::visibility($page),
            'childCreateUrl' => PageLinks::create($page->id),
            'parents' => array_map(static fn (PageNode $option): array => [
                'id' => $option->id,
                'title' => $option->title,
                'depth' => $option->depth,
            ], $parents->flatten()),
            'children' => array_map(static fn (PageNode $child): array => [
                'title' => $child->title,
                'path' => $child->path?->value,
                'state' => PageState::of($child->status, $child->hidden)->value,
                'showUrl' => PageLinks::show($child->id),
            ], $node->children ?? []),
            'menuPlace' => self::menuPlace($pages, $pages->menuPlaceOf($page->id)),
            'menuSwitches' => self::menuSwitches($page, $pages, $menus, $otherMenus),
            'tags' => self::tags($page, $tags),
            'schedule' => self::schedule($page),
            'keepDays' => (int) config('made-cms-package.pages.keep_deleted_days', 30),
            'basics' => AddressHint::make($page, $screens, $removal->references, $formerAddress, $moved, $words),
            'removal' => RemovalCard::make($page, $removal, $removalStep, $removalChoice, $words),
            'words' => $words,
            'meta' => GoogleCard::make($page, $screens, $meta, $fallbackTitle, $metaSaved, $googleSeen, $words),
            'share' => ShareCard::make($page, $screens, $meta, $share, $folder, $shareSaved, $words),
            'attention' => AttentionCard::make($page, $screens, $attention, $summary->media, $words),
            'strips' => StripsCard::make($page, $summary->strips),
            'summary' => self::summary($pages, $types, $summary, $names, self::otherMenuPlaces($page, $pages, $menus, $otherMenus)),
            'files' => self::files($page, $screens, $summary->media),
            'links' => self::links($page, $screens, $links, $removal->references),
            'versions' => VersionsCard::make($page, $history, $restored, $names, $words),
        ], $pages, $page);
    }

    /**
     * The switch "Publiceren op een moment" in the basics: the planned moment in the timezone of the app, as the field
     * of the browser holds it, the line that says when the draft goes live, and the timezone when it is not the one of
     * the Netherlands.
     *
     * @return array{on: bool, value: string|null, hint: string, zone: string|null, publishNowUrl: string}
     */
    private static function schedule(Page $page): array
    {
        $locale = Locale::launcher();
        $text = static fn (string $key, array $replace = []): string => (string) __('made-cms-package::pages.show.schedule.'.$key, $replace, $locale);
        $zone = config()->string('app.timezone');
        $moment = $page->publish_at;
        $live = $page->status === PageStatus::Published;

        $hint = match (true) {
            $moment === null => $text($live ? 'off_live' : 'off_new'),
            $moment->lessThanOrEqualTo(now()) => $text('late', ['at' => Day::at($moment, $locale)]),
            $live && $page->draft_strips === null => $text('on', ['at' => Day::at($moment, $locale)]).' '.$text('nothing'),
            default => $text('on', ['at' => Day::at($moment, $locale)]),
        };

        return [
            'on' => $moment !== null,
            'value' => $moment === null ? null : Day::input($moment),
            'hint' => $hint,
            'zone' => $zone === 'Europe/Amsterdam' ? null : $text('zone', ['zone' => $zone]),
            'publishNowUrl' => PageLinks::publishNow($page),
        ];
    }

    /**
     * The files on the working copy per kind, "3 foto’s, 1 document"; null for none.
     *
     * @param  callable(string, int, array<string, string>): string  $count
     */
    private static function fileCount(PageMedia $media, callable $count): ?string
    {
        $kinds = array_filter($media->countPerKind());

        return $kinds === [] ? null : implode(', ', array_map(
            static fn (string $kind, int $number): string => $count('files.'.$kind, $number, []),
            array_keys($kinds),
            $kinds,
        ));
    }

    /**
     * The card "Links van en naar deze pagina" (design 15.2, issue #96): the links on the working copy to the site,
     * elsewhere with their domains and broken with the first; under "Hier komen bezoekers vandaan" the pages that link
     * here (the count of "Weghalen") and the redirects to the page with their use in the window of Redirects. Only an
     * editor who opens Links gets the way there.
     *
     * @param  list<Screen>  $screens
     * @return array{
     *     counts: list<array{number: int, text: string, alarm: bool}>,
     *     incoming: string,
     *     url: string|null,
     * }
     */
    private static function links(Page $page, array $screens, PageLinkOverview $links, PageReferences $references): array
    {
        $locale = Locale::launcher();
        $text = static fn (string $key, array $replace = []): string => (string) __('made-cms-package::pages.show.links.'.$key, $replace, $locale);
        $choice = static fn (string $key, int $count, array $replace = []): string => trans_choice('made-cms-package::pages.show.links.'.$key, $count, $replace, $locale);

        $domains = array_slice($links->domains, 0, self::LINK_DOMAINS);
        $otherDomains = count($links->domains) - count($domains);
        $elsewhere = $choice('elsewhere', $links->elsewhere);

        if ($domains !== []) {
            $elsewhere .= ' · '.implode(', ', $domains).($otherDomains > 0 ? ' '.trans_choice('made-cms-package::pages.show.list.more', $otherDomains, [], $locale) : '');
        }

        $broken = $text('broken');

        if ($links->firstBroken !== null) {
            $broken .= ' · '.__('made-cms-package::links.problems.'.$links->firstBroken->problem, ['target' => $links->firstBroken->target], $locale);
        }

        $incoming = [];

        if ($references->pages !== []) {
            $incoming[] = $choice('pages', count($references->pages), [
                'names' => Words::few(array_map(static fn (ReferringPage $referring): string => Emphasis::plain($referring->title), $references->pages), $locale),
            ]);
        }

        if (count($links->redirects) === 1) {
            $incoming[] = $text('redirect', [
                'from' => $links->redirects[0]->from->value,
                'to' => (string) $page->route?->path,
                'uses' => $choice('uses', $links->uses()),
            ]);
        } elseif ($links->redirects !== []) {
            $incoming[] = $choice('redirects', count($links->redirects), [
                'paths' => Words::few(array_map(static fn (IncomingRedirect $redirect): string => $redirect->from->value, $links->redirects), $locale),
                'uses' => $choice('uses_together', $links->uses()),
            ]);
        }

        return [
            'counts' => $links->hasLinks() ? [
                ['number' => $links->site, 'text' => $choice('site', $links->site), 'alarm' => false],
                ['number' => $links->elsewhere, 'text' => $elsewhere, 'alarm' => false],
                ['number' => $links->broken, 'text' => $broken, 'alarm' => $links->broken > 0],
            ] : [],
            'incoming' => $incoming === [] ? $text('nothing') : implode(' ', $incoming),
            'url' => in_array(Screen::Links, $screens, true) ? LinksAddress::page($page->id) : null,
        ];
    }

    /**
     * The card "Bestanden op deze pagina" (design 15.2): the files on the working copy small, in the order of the page,
     * an amber dot on a photo without an alt text and a line about those. Only an editor who opens Media gets the
     * ways there: a file opens chosen, "Open in Media" searches the library for the name of the page.
     *
     * @param  list<Screen>  $screens
     * @return array{
     *     available: bool,
     *     items: list<array{name: string, kind: string, thumb: string|null, noAlt: bool, url: string|null}>,
     *     searchUrl: string|null,
     *     alt: array{text: string, link: string|null, url: string|null}|null,
     * }
     */
    private static function files(Page $page, array $screens, PageMedia $media): array
    {
        $locale = Locale::launcher();
        $library = in_array(Screen::Media, $screens, true);
        $missing = count($media->withoutAlt);
        $count = static fn (string $key): string => trans_choice('made-cms-package::pages.show.files.'.$key, $missing, [], $locale);

        return [
            'available' => $media->available,
            'items' => array_map(static fn (MediaFile $file): array => [
                'name' => MediaDetails::fileName($file),
                'kind' => $file->kind->value,
                'thumb' => $file->thumb,
                'noAlt' => in_array($file->id, $media->withoutAlt, true),
                'url' => $library ? MediaLinks::file($file->id) : null,
            ], $media->files),
            'searchUrl' => $library ? MediaLinks::search($page->title) : null,
            'alt' => $missing === 0 ? null : [
                'text' => $count(match (MissingAltLinks::screen($screens)) {
                    Screen::AltTexts => 'alt_alt_texts',
                    Screen::Media => 'alt',
                    default => 'alt_elsewhere',
                }),
                'link' => MissingAltLinks::screen($screens) === null ? null : $count('alt_link'),
                'url' => MissingAltLinks::url($screens, $missing, $media->withoutAlt[0]),
            ],
        ];
    }

    /**
     * The column "In het kort": how the page stands in one sentence, the facts about it, and how saving works here.
     *
     * @param  array<int, string>  $names
     * @param  list<array{label: string, value: string}>  $otherMenus  the place of the page in each other menu that holds it
     * @return array{line: string, facts: list<array{label: string, value: string}>, note: string}
     */
    private static function summary(PageTree $pages, PageTypes $types, PageSummary $summary, array $names, array $otherMenus): array
    {
        $locale = Locale::launcher();
        $text = static fn (string $key, array $replace = []): string => (string) __('made-cms-package::pages.show.summary.'.$key, $replace, $locale);
        $count = static fn (string $key, int $count, array $replace = []): string => trans_choice('made-cms-package::pages.show.summary.'.$key, $count, $replace, $locale);
        $day = static fn (?CarbonImmutable $moment): string => $moment === null ? '' : Day::long($moment, $locale);
        $created = $day($summary->createdAt);
        $creator = $summary->createdBy === null ? null : ($names[$summary->createdBy] ?? null);

        $facts = [
            ['label' => $text('type'), 'value' => PageTypeName::of($types, $summary->type, $locale)],
            ['label' => $text('parent'), 'value' => $summary->parentTitle ?? (string) __('made-cms-package::pages.show.parent.root', [], $locale)],
            ['label' => $text('menu.label'), 'value' => self::menuName($pages, $summary->menuPlace, $text)],
            ...$otherMenus,
            ['label' => $text('children.label'), 'value' => $count('children.count', $summary->children)],
            ['label' => $text('strips.label'), 'value' => $count('strips.count', count($summary->strips->strips), [
                'fields' => $count('strips.fields', $summary->fields),
            ])],
        ];

        if ($summary->media->available) {
            $facts[] = ['label' => $text('files.label'), 'value' => self::fileCount($summary->media, $count) ?? $text('files.none')];
        }

        if ($summary->createdAt !== null) {
            $facts[] = [
                'label' => $text('created.label'),
                'value' => $creator === null ? $created : $text('created.by', ['date' => $created, 'name' => $creator]),
            ];
        }

        return [
            'line' => self::line($summary, $names, $day, $text),
            'facts' => $facts,
            'note' => $text('note'),
        ];
    }

    /**
     * How the page stands in one sentence: a draft since when and by whom it was created, a page visitors can open
     * when it was published and changed last, and by whom; a name that is not known is left out.
     *
     * @param  array<int, string>  $names
     * @param  callable(?CarbonImmutable): string  $day
     * @param  callable(string, array<string, string>): string  $text
     */
    private static function line(PageSummary $summary, array $names, callable $day, callable $text): string
    {
        if ($summary->state === PageState::Draft) {
            $name = $summary->createdBy === null ? null : ($names[$summary->createdBy] ?? null);

            return $text('line.draft'.($name === null ? '_unknown' : ''), ['created' => $day($summary->createdAt), 'name' => (string) $name]);
        }

        $name = $summary->updatedBy === null ? null : ($names[$summary->updatedBy] ?? null);

        return $text('line.'.$summary->state->value.($name === null ? '_unknown' : ''), [
            'published' => $day($summary->publishedAt),
            'updated' => $day($summary->updatedAt ?? $summary->publishedAt),
            'name' => (string) $name,
        ]);
    }

    /**
     * @param  callable(string, array<string, int|string>): string  $text
     */
    private static function menuName(PageTree $pages, ?MenuPlace $place, callable $text): string
    {
        $hint = self::menuPlace($pages, $place);

        return $hint === null ? $text('menu.off', []) : $text('menu.'.$hint['hint'], $hint['replace']);
    }

    /**
     * The tags of the page in its basics: their names, and every tag of the site to tick with those of the page ticked.
     *
     * @return array{names: list<string>, label: string, options: list<array{id: int, name: string, search: string, pages: string, checked: bool}>, manageUrl: string}
     */
    private static function tags(Page $page, PageTags $tags): array
    {
        $locale = Locale::launcher();

        return [
            'names' => $tags->namesOf($page->id),
            'label' => (string) __('made-cms-package::pages.tags.label', ['title' => $page->title], $locale),
            'options' => TagOptions::of($tags->all(), $locale, array_map(static fn (TagSummary $tag): int => $tag->id, $tags->of($page->id))),
            'manageUrl' => PageLinks::tagsScreen(),
        ];
    }

    /**
     * A switch per menu the site names next to the main menu, on for the menus that hold the page, with its place in
     * each: among the pages the site shows there, after publishing for a draft, or on hold while it is hidden.
     *
     * @return list<array{name: string, switchId: string, switchOld: string, label: string, hint: string, checked: bool}>
     */
    private static function menuSwitches(Page $page, PageTree $pages, Menus $menus, OtherMenus $otherMenus): array
    {
        $locale = Locale::launcher();

        return array_map(static function (SiteMenu $menu) use ($page, $pages, $otherMenus, $locale): array {
            $place = $pages->placeInMenu($otherMenus->pagesIn($menu->key), $page->id);
            $replace = ['menu' => $menu->name, 'position' => (int) $place?->position, 'total' => (int) $place?->total];

            return [
                'name' => 'menus['.$menu->key.']',
                'switchId' => 'made-cms-menu-'.$menu->key,
                'switchOld' => 'menus.'.$menu->key,
                'label' => (string) __('made-cms-package::pages.show.menus.label', ['menu' => $menu->name], $locale),
                'hint' => (string) __('made-cms-package::pages.show.menus.'.self::otherMenuPlace($place), $replace, $locale),
                'checked' => in_array($page->id, $otherMenus->pagesIn($menu->key), true),
            ];
        }, $menus->all());
    }

    /**
     * The place of the page in each other menu that holds it, for "In het kort".
     *
     * @return list<array{label: string, value: string}>
     */
    private static function otherMenuPlaces(Page $page, PageTree $pages, Menus $menus, OtherMenus $otherMenus): array
    {
        $locale = Locale::launcher();
        $places = [];

        foreach ($menus->all() as $menu) {
            $place = $pages->placeInMenu($otherMenus->pagesIn($menu->key), $page->id);

            if ($place !== null) {
                $places[] = [
                    'label' => $menu->name,
                    'value' => (string) __('made-cms-package::pages.show.summary.menu.'.self::otherMenuPlace($place), [
                        'position' => (int) $place->position,
                        'total' => (int) $place->total,
                    ], $locale),
                ];
            }
        }

        return $places;
    }

    /**
     * The text of a place in another menu: one level, so never on hold for a page above it.
     */
    private static function otherMenuPlace(?MenuPlace $place): string
    {
        return match ($place?->reason) {
            null => 'off',
            MenuPlaceReason::Publish => 'publish',
            MenuPlaceReason::WhileHidden => 'while_hidden',
            MenuPlaceReason::Position, MenuPlaceReason::Parent => 'position',
        };
    }

    /**
     * What the menu switch says about the place of the page in the menu of the site; null for a page outside the menu.
     *
     * @return array{hint: string, replace: array<string, int|string>}|null
     */
    private static function menuPlace(PageTree $pages, ?MenuPlace $place): ?array
    {
        if ($place === null) {
            return null;
        }

        return [
            'hint' => $place->reason->value,
            'replace' => match ($place->reason) {
                MenuPlaceReason::Position, MenuPlaceReason::Publish => ['position' => (int) $place->position, 'total' => (int) $place->total],
                MenuPlaceReason::Parent => ['parent' => $pages->find((int) $place->parentId)->title ?? ''],
                MenuPlaceReason::WhileHidden => [],
            },
        ];
    }
}
