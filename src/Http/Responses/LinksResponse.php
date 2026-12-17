<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\IncomingRedirect;
use Made\CmsPackage\Content\Data\LinkedPlace;
use Made\CmsPackage\Content\Data\LinkOnPage;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkPage;
use Made\CmsPackage\Content\Data\LinkPanel;
use Made\CmsPackage\Content\Data\LinkSearch;
use Made\CmsPackage\Content\Data\LinksOverview;
use Made\CmsPackage\Content\Data\ListedLink;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Enums\LinkFilter;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Enums\LinkScope;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Enums\LinkView;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\LinksAddress;
use Made\CmsPackage\Http\Cms\LinkWords;
use Made\CmsPackage\Http\Cms\MediaLinks;
use Made\CmsPackage\Http\Cms\Menu;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Cms\PageScreen;
use Made\CmsPackage\Http\Cms\PlaceNote;
use Made\CmsPackage\Http\Cms\RedirectForm;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Cms\Words;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;
use Symfony\Component\HttpFoundation\Response;

/**
 * The screen Links (design 9.3, 9.4): the filters, the destinations with the panel of the open one, or the pages with
 * the links of the open one. Content gives facts; the words and the ways to another screen are made here, the latter
 * only to a screen the editor opens.
 */
final class LinksResponse
{
    /** The places of a destination the panel shows at once; the rest folds open below them. */
    private const int PLACES = 8;

    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  int  $shown  how many rows the address asks for; the open one is always among them
     * @param  array{text: string, tone: string}|null  $done  what the last action did with the open destination, said once with the tone of its dot (LinksRedirect)
     * @param  string|null  $round  that a round over every address started or runs, said once (LinksRedirect)
     */
    public static function make(Editor $editor, array $screens, LinksOverview $overview, int $shown, ?array $done = null, ?string $round = null): Response
    {
        $byPage = $overview->view === LinkView::Pages;
        $ids = $byPage
            ? array_map(static fn (LinkPage $page): int => $page->id, $overview->pages)
            : array_map(static fn (ListedLink $link): int => $link->id, $overview->links);
        $shown = self::including($shown, $ids, $byPage ? $overview->openPage : $overview->panel?->link->id);
        $search = new LinkSearch($overview->view, $overview->filter, $overview->panel?->link->id, $overview->openPage);

        return Shell::respond('made-cms-package-launcher::cms.links.index', $editor, $screens, Screen::Links, [
            'screen' => Screen::Links,
            'screenUrl' => Menu::url(Screen::Links),
            'filters' => self::filters($overview),
            'view' => $overview->view->value,
            'views' => array_map(static fn (LinkView $view): array => [
                'label' => self::text('views.'.$view->value),
                'url' => LinksAddress::url(new LinkSearch($view, $overview->filter)),
                'current' => $view === $overview->view,
            ], LinkView::cases()),
            'check' => self::check($overview, $search, $shown),
            'round' => $round,
            'empty' => $overview->counts[LinkFilter::All->value] === 0,
            'sorted' => self::text($byPage ? 'pages.heading.'.$overview->filter->value : 'sorted.'.$overview->filter->value),
            'links' => array_map(static fn (ListedLink $link): array => self::row($link, $overview, $shown), array_slice($overview->links, 0, $shown)),
            'pages' => array_map(static fn (LinkPage $page): array => self::page($page, $overview, $screens, $shown), array_slice($overview->pages, 0, $shown)),
            'more' => count($ids) <= $shown ? null : [
                'url' => LinksAddress::url($search, $shown + LinksAddress::ROUND),
                'shown' => self::text('shown', ['shown' => (string) $shown, 'count' => (string) count($ids)]),
            ],
            'internal' => self::internal($overview),
            'panel' => $overview->panel === null ? null : self::panel($overview->panel, $search, $shown, $screens),
            'anchor' => LinksAddress::PANEL,
            'done' => $done['text'] ?? null,
            'doneTone' => $done['tone'] ?? null,
        ]);
    }

    /**
     * The rows to show: what the address asks for, and as many rounds more as it takes to hold the open one.
     *
     * @param  list<int>  $ids
     */
    private static function including(int $shown, array $ids, ?int $open): int
    {
        $at = $open === null ? false : array_search($open, $ids, true);

        return $at === false ? $shown : max($shown, intdiv($at, LinksAddress::ROUND) * LinksAddress::ROUND + LinksAddress::ROUND);
    }

    /**
     * @return list<array{value: string, label: string, pressed: bool, dot: string|null}>
     */
    private static function filters(LinksOverview $overview): array
    {
        $filters = [];

        foreach (LinkFilter::cases() as $filter) {
            $count = $overview->counts[$filter->value];

            if ($count > 0 || $filter === LinkFilter::All) {
                $filters[] = [
                    'value' => $filter->value,
                    'label' => self::choice('filters.'.$filter->value, $count),
                    'pressed' => $filter === $overview->filter,
                    'dot' => $filter === LinkFilter::Broken ? 'alarm' : null,
                ];
            }
        }

        return $filters;
    }

    /**
     * When the addresses were checked, with the button that checks them again, or that a round runs now.
     *
     * @return array{text: string, running: bool, url: string, fields: array<string, string>, reloadUrl: string}
     */
    private static function check(LinksOverview $overview, LinkSearch $search, int $shown): array
    {
        $locale = Locale::launcher();

        return [
            'text' => match (true) {
                $overview->checkingSince !== null => self::text('checked.running', ['moment' => Day::at($overview->checkingSince, $locale)]),
                $overview->checkedAt !== null => self::text('checked.at', ['moment' => Day::at($overview->checkedAt, $locale)]),
                default => self::text('checked.never'),
            },
            'running' => $overview->checkingSince !== null,
            'url' => LinksAddress::checkAll(),
            'fields' => LinksAddress::query($search, $shown),
            'reloadUrl' => LinksAddress::url($search, $shown),
        ];
    }

    /**
     * The links to the site itself below those to other sites (design 9.3).
     *
     * @return array{text: string, url: string}|null
     */
    private static function internal(LinksOverview $overview): ?array
    {
        $count = $overview->counts[LinkFilter::Internal->value];

        if ($overview->view !== LinkView::Destinations || $overview->filter !== LinkFilter::External || $count === 0) {
            return null;
        }

        $text = self::choice('internal.text', $count);

        return [
            'text' => $overview->internalBroken === 0 ? $text : self::text('internal.broken', ['internal' => $text, 'count' => (string) $overview->internalBroken]),
            'url' => LinksAddress::destination(filter: LinkFilter::Internal),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(ListedLink $link, LinksOverview $overview, int $shown): array
    {
        return [
            'title' => LinkWords::of($link)->title(),
            'meta' => self::choice('on_pages', $link->pages).' · '.self::standing($link),
            'tone' => self::tone($link),
            'chips' => self::chips($link->defaults, $link),
            'url' => LinksAddress::destination($link->id, $overview->filter, $shown),
            'open' => $overview->panel?->link->id === $link->id,
        ];
    }

    /**
     * How a destination stands in a few words: an address by its last check, anything else by what it is, and whatever
     * a visitor misses by why.
     */
    private static function standing(ListedLink $link): string
    {
        $reason = ['reason' => self::reason($link)];

        return match (true) {
            $link->standing->isBroken() => self::text('standing.broken', $reason),
            $link->kind !== LinkKind::Address => LinkWords::of($link)->sub(),
            $link->standing === LinkStanding::CannotCheck => self::text('standing.cannot_check', $reason),
            $link->problem !== null => self::text('standing.failing', $reason),
            default => self::text('standing.'.($link->standing === LinkStanding::Works ? 'works' : 'unchecked')),
        };
    }

    private static function reason(ListedLink $link): string
    {
        return self::text('reasons.'.($link->problem ?? 'broken'));
    }

    private static function tone(ListedLink $link): string
    {
        return match (true) {
            $link->standing->isBroken() => 'alarm',
            $link->standing === LinkStanding::Draft => 'let',
            in_array($link->standing, [LinkStanding::Unchecked, LinkStanding::CannotCheck], true) => 'stil',
            $link->problem !== null => 'let',
            default => 'goed',
        };
    }

    /**
     * How a link opens, as small labels: a new tab and what a search engine reads.
     *
     * @return list<string>
     */
    private static function chips(LinkOptions $options, ListedLink $link): array
    {
        return [
            ...($link->kind->hasRel() ? $options->relValues() : []),
            ...($link->kind->opensInTab() && $options->newTab ? [self::text('chip_new_tab')] : []),
        ];
    }

    /**
     * @param  list<Screen>  $screens
     * @return array<string, mixed>
     */
    private static function panel(LinkPanel $panel, LinkSearch $search, int $shown, array $screens): array
    {
        $link = $panel->link;
        $words = LinkWords::of($link);
        $places = array_map(static fn (LinkedPlace $place): array => self::place($place, $link, $screens), $panel->places);
        $own = count(array_filter($panel->places, static fn (LinkedPlace $place): bool => $place->differs));
        $checked = $words->check();

        return [
            'kind' => self::text('panel.kinds.'.self::kind($link)),
            'title' => $words->title(),
            'tone' => self::tone($link),
            'standing' => match (true) {
                $checked !== null && $link->standing !== LinkStanding::CannotCheck && $link->problem !== null => ucfirst(self::standing($link)).' · '.self::checkedOn($link),
                $checked !== null => $checked,
                default => ucfirst(self::standing($link)),
            },
            'note' => $link->standing !== LinkStanding::Draft ? null : self::text($link->kind === LinkKind::Strip ? 'panel.draft_strip' : 'panel.draft'),
            'open' => self::opens($link, $screens),
            'checkUrl' => $link->kind === LinkKind::Address && Site::absolute((string) $link->url) !== null ? LinksAddress::check($link->id) : null,
            'fields' => LinksAddress::query($search, $shown),
            'placesHeading' => self::choice('panel.places', $link->pages),
            'places' => array_slice($places, 0, self::PLACES),
            'morePlaces' => array_slice($places, self::PLACES),
            'morePlacesLabel' => self::choice('panel.more_places', max(count($places) - self::PLACES, 1)),
            'redirects' => $panel->redirects === [] ? null : [
                'text' => self::text('panel.redirects', ['paths' => Words::few(array_map(static fn (IncomingRedirect $redirect): string => $redirect->from->value, $panel->redirects), Locale::launcher())]),
                'url' => in_array(Screen::Redirects, $screens, true) ? Menu::url(Screen::Redirects) : null,
            ],
            'form' => ! $link->kind->opensInTab() ? null : [
                'url' => LinksAddress::update($link->id),
                'legend' => self::text($link->kind->hasRel() ? 'panel.search_engines' : 'panel.opening'),
                'rel' => ! $link->kind->hasRel() ? [] : array_map(static fn (LinkRel $rel): array => [
                    'value' => $rel->value,
                    'text' => self::text('panel.options.'.$rel->value),
                    'on' => in_array($rel, $link->defaults->rel, true),
                ], LinkRel::cases()),
                'newTab' => $link->defaults->newTab,
                'submit' => self::choice('panel.save', $link->pages),
                'own' => $own === 0 ? null : self::choice('panel.own_note', $own),
            ],
            'replace' => $link->pages === 0 ? null : self::replace($panel, $search, $shown),
            'program' => match ($link->kind) {
                LinkKind::Email => (string) __('made-cms-package::cms.edit.link_target.line.email', [], Locale::launcher()),
                LinkKind::Phone => (string) __('made-cms-package::cms.edit.link_target.line.phone', [], Locale::launcher()),
                default => null,
            },
        ];
    }

    /**
     * "Vervang" (design 9.4): a page of the site or an address, as "Naar" of a redirect, open while the destination is
     * broken. What the destination is now stands in the field, so a typo is fixed where it was made.
     *
     * @return array<string, mixed>
     */
    private static function replace(LinkPanel $panel, LinkSearch $search, int $shown): array
    {
        $link = $panel->link;

        return [
            'url' => LinksAddress::replace($link->id),
            'anchor' => LinksAddress::REPLACE,
            'fields' => LinksAddress::query($search, $shown),
            'open' => $link->standing->isBroken(),
            'toKind' => $link->kind === LinkKind::Page ? RedirectForm::PAGE : RedirectForm::ADDRESS,
            'address' => match ($link->kind) {
                LinkKind::Address => (string) $link->url,
                LinkKind::Email => (string) $link->email,
                LinkKind::Phone => (string) $link->phone,
                default => '',
            },
            'destinations' => array_map(static fn (PageNode $page): array => [
                'id' => $page->id,
                'label' => self::text('replace.page_choice', ['title' => Emphasis::plain($page->title), 'path' => $page->path->value ?? '']),
            ], $panel->destinations),
            'submit' => self::choice('replace.submit', $link->pages),
            'note' => trim(self::text('replace.note').' '.($panel->redirects === [] ? '' : self::text('replace.note_redirects'))),
        ];
    }

    private static function checkedOn(ListedLink $link): string
    {
        return $link->checkedAt === null ? '' : lcfirst(self::text('checked.at', ['moment' => Day::at($link->checkedAt, Locale::launcher())]));
    }

    private static function kind(ListedLink $link): string
    {
        return match ($link->kind) {
            LinkKind::Page => $link->page?->article === true ? 'article' : 'page',
            LinkKind::Address => $link->scope === LinkScope::Elsewhere ? 'external' : 'site',
            default => $link->kind->value,
        };
    }

    /**
     * Where the panel opens the destination itself: an address, a page or a strip visitors reach, or the document in
     * Media for who opens that.
     *
     * @param  list<Screen>  $screens
     * @return array{url: string, label: string, newTab: bool}|null
     */
    private static function opens(ListedLink $link, array $screens): ?array
    {
        $address = $link->kind === LinkKind::Address ? Site::absolute((string) $link->url) : null;
        $path = $link->standing === LinkStanding::Works ? $link->page?->path?->value : null;

        return match (true) {
            $address !== null => ['url' => $address, 'label' => self::text('panel.open.address'), 'newTab' => true],
            $path !== null => ['url' => request()->getBaseUrl().$path.($link->strip === null ? '' : '#'.$link->strip->anchor), 'label' => self::text('panel.open.site'), 'newTab' => true],
            $link->file !== null && in_array(Screen::Media, $screens, true) => ['url' => MediaLinks::file($link->file->id), 'label' => self::text('panel.open.file'), 'newTab' => false],
            default => null,
        };
    }

    /**
     * A place in the panel of its destination.
     *
     * @param  list<Screen>  $screens
     * @return array<string, mixed>
     */
    private static function place(LinkedPlace $place, ListedLink $link, array $screens): array
    {
        $text = self::textOf($place);

        return [
            'page' => Emphasis::plain($place->pageTitle),
            'text' => $text === null ? null : self::text('panel.as', ['text' => $text]),
            'strip' => self::text('panel.strip', ['strip' => $place->stripLabel]),
            'notes' => array_values(array_filter([PlaceNote::ofLink($place, Locale::launcher()), self::own($place, $link)])),
            'vague' => self::vague($place, $link),
            'url' => self::edit($place, $screens),
        ];
    }

    private static function textOf(LinkedPlace $place): ?string
    {
        $text = Emphasis::plain((string) $place->text);

        return trim($text) === '' ? null : $text;
    }

    /**
     * What a place chose for itself, only what differs from the default of its destination.
     */
    private static function own(LinkedPlace $place, ListedLink $link): ?string
    {
        if (! $place->differs) {
            return null;
        }

        $choice = [];

        if ($place->options->newTab !== $link->defaults->newTab) {
            $choice[] = self::text($place->options->newTab ? 'panel.own_choice.new_tab' : 'panel.own_choice.same_tab');
        }

        if ($place->options->rel !== $link->defaults->rel) {
            $choice[] = $place->options->rel === []
                ? self::text('panel.own_choice.no_rel')
                : self::text('panel.own_choice.rel', ['rel' => implode(', ', $place->options->relValues())]);
        }

        return $choice === [] ? null : self::text('panel.own', ['choice' => implode(', ', $choice)]);
    }

    /**
     * That the text of a link says nothing, with the title of the page it goes to as a better one.
     */
    private static function vague(LinkedPlace $place, ListedLink $link): ?string
    {
        if (! $place->vague) {
            return null;
        }

        return $link->kind === LinkKind::Page && $link->page !== null
            ? self::text('panel.vague_suggestion', ['text' => Emphasis::plain($link->page->title)])
            : self::text('panel.vague');
    }

    /**
     * Where the text of the link is written: its strip in the edit shell, only for an editor who opens the screen of
     * the page. A strip the draft took away is no longer there to open.
     *
     * @param  list<Screen>  $screens
     */
    private static function edit(LinkedPlace $place, array $screens): ?string
    {
        if (! in_array(PageScreen::ofCollection($place->pageCollection), $screens, true)) {
            return null;
        }

        return PageLinks::edit($place->pageId, $place->inDraft || ! $place->pageHasDraft ? $place->stripId : null);
    }

    /**
     * @param  list<Screen>  $screens
     * @return array<string, mixed>
     */
    private static function page(LinkPage $page, LinksOverview $overview, array $screens, int $shown): array
    {
        $open = $page->id === $overview->openPage;

        return [
            'anchor' => LinksAddress::pageRow($page->id),
            'title' => Emphasis::plain($page->title),
            'path' => $page->path->value ?? self::text('pages.no_address'),
            'site' => $page->site,
            'elsewhere' => $page->elsewhere,
            'broken' => $page->broken,
            'open' => $open,
            // A row that is open folds again: the same list without a page.
            'url' => $open
                ? LinksAddress::url(new LinkSearch(LinkView::Pages, $overview->filter), $shown).'#'.LinksAddress::pageRow($page->id)
                : LinksAddress::page($page->id, $overview->filter, $shown),
            'links' => $open ? array_map(static fn (LinkOnPage $each): array => self::onPage($each, $screens), $overview->onPage) : [],
        ];
    }

    /**
     * @param  list<Screen>  $screens
     * @return array<string, mixed>
     */
    private static function onPage(LinkOnPage $each, array $screens): array
    {
        $link = $each->link;
        $text = self::textOf($each->place);

        return [
            'tone' => self::tone($link),
            'text' => $text === null ? self::text('pages.no_text') : '“'.$text.'”',
            'target' => LinkWords::of($link)->title(),
            'targetUrl' => LinksAddress::destination($link->id),
            'standing' => $link->standing->isBroken() || $link->problem !== null ? self::standing($link) : null,
            'scope' => self::text('pages.scopes.'.$link->scope->value),
            'chips' => self::chips($each->place->options, $link),
            'notes' => array_filter([PlaceNote::ofLink($each->place, Locale::launcher())]),
            'vague' => self::vague($each->place, $link),
            'editUrl' => self::edit($each->place, $screens),
            'editLabel' => self::text('pages.edit_label', ['text' => $text ?? self::text('pages.no_text')]),
            // A broken link is mended for every page at once, in the panel of its destination.
            'replaceUrl' => $link->standing->isBroken() ? LinksAddress::replacing($link->id, LinkFilter::Broken) : null,
            'replaceLabel' => self::text('pages.replace_label', ['text' => $text ?? self::text('pages.no_text')]),
        ];
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::links.screen.'.$key, $replace, Locale::launcher());
    }

    private static function choice(string $key, int $count): string
    {
        return trans_choice('made-cms-package::links.screen.'.$key, $count, ['count' => $count], Locale::launcher());
    }
}
