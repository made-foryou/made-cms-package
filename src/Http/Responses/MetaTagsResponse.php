<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\CountImagesWithoutAlt;
use Made\CmsPackage\Content\Actions\CountNotFoundDoors;
use Made\CmsPackage\Content\Actions\MeasureMeta;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\MetaLength;
use Made\CmsPackage\Content\Data\MetaOverview;
use Made\CmsPackage\Content\Data\MetaPanel;
use Made\CmsPackage\Content\Data\MetaRoundPlace;
use Made\CmsPackage\Content\Data\MetaRow;
use Made\CmsPackage\Content\Enums\MetaField;
use Made\CmsPackage\Content\Enums\MetaFilter;
use Made\CmsPackage\Content\Enums\PageKind;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\CollectionName;
use Made\CmsPackage\Http\Cms\GoogleResult;
use Made\CmsPackage\Http\Cms\Menu;
use Made\CmsPackage\Http\Cms\MetaLinks;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Support\Locale;

/**
 * The Meta-overzicht (design 9.1, 17.1, 17.2): every page with how its title and description measure up to what Google
 * shows, in menu order, and the page to work through beside the list.
 */
final class MetaTagsResponse
{
    /**
     * Up to this many points the progress is a mark per point, as in the design; more no one counts at a glance, so the
     * progress is one bar then.
     */
    public const int SEGMENTS = 12;

    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  string|null  $saved  the name of the page just saved, which the panel says once (MetaRedirect)
     */
    public static function make(Editor $editor, array $screens, MetaOverview $overview, ?string $saved = null): Response
    {
        $round = $overview->rows->round();
        $words = self::words($overview);
        $collections = app(Collections::class);

        return Shell::respond('made-cms-package-launcher::cms.meta.index', $editor, $screens, Screen::MetaTags, [
            'screen' => Screen::MetaTags,
            'intro' => self::intro($overview, $words),
            'workUrl' => $round === [] ? null : MetaLinks::screen($overview->filter, $round[0]->id, panel: true, kind: $overview->kind),
            'workLabel' => self::choice('work', count($round)),
            'screenUrl' => Menu::url(Screen::MetaTags),
            'anchor' => MetaLinks::PANEL,
            'kinds' => self::kinds($overview),
            'kind' => MetaLinks::kindWord($overview->kind),
            'filter' => $overview->filter->value,
            'filters' => array_map(static fn (MetaFilter $filter): array => [
                'value' => $filter->value,
                'label' => self::choice('filters.'.$filter->value.($filter === MetaFilter::All ? $words : ''), $overview->count($filter)),
                'pressed' => $filter === $overview->filter,
                'dot' => match ($filter) {
                    MetaFilter::Missing => 'alarm',
                    MetaFilter::Long => 'let',
                    MetaFilter::Ok => 'goed',
                    MetaFilter::All => null,
                },
            ], $overview->offered()),
            'openPage' => $overview->panel?->row->id,
            'done' => $overview->done,
            'finished' => $overview->finished(),
            'rows' => array_map(static fn (MetaRow $row): array => self::row($row, $overview, $collections), $overview->listed()),
            'list' => [
                'heading' => self::text('list.heading'.$words),
                'order' => self::text('list.order'.$words),
                'empty' => self::text('list.empty'.($words === '_article' ? $words : '')),
            ],
            'legend' => self::text('list.legend', self::limits()),
            'finishedWords' => [
                'heading' => self::text('finished.heading'.$words),
                'text' => self::text('finished.text'.$words, self::limits()),
                'hint' => self::text('finished.hint'.$words),
            ],
            'panel' => $overview->panel === null ? null : self::panel($overview, $overview->panel),
            'next' => self::nextSteps($screens),
            'saved' => $saved === null ? null : self::text('panel.saved', ['title' => $saved]),
        ], $overview->rows->tree);
    }

    /**
     * The words of the list: of the pages, of the articles, or of both once the site has articles and shows both; the
     * suffix of their keys.
     */
    private static function words(MetaOverview $overview): string
    {
        return match (true) {
            $overview->kind === PageKind::Article => '_article',
            $overview->kind === null && $overview->countKind(PageKind::Article) > 0 => '_mixed',
            default => '',
        };
    }

    /**
     * The choice between the pages and the articles, offered only once the site has articles: both, or one kind with
     * its number. Choosing keeps the filter and the open page and starts the round anew.
     *
     * @return list<array{value: string, label: string, pressed: bool}>|null
     */
    private static function kinds(MetaOverview $overview): ?array
    {
        if ($overview->countKind(PageKind::Article) === 0) {
            return null;
        }

        return [
            ['value' => 'alles', 'label' => self::text('kinds.all'), 'pressed' => $overview->kind === null],
            ...array_map(static fn (PageKind $kind): array => [
                'value' => (string) MetaLinks::kindWord($kind),
                'label' => self::choice('kinds.'.$kind->value, $overview->countKind($kind)),
                'pressed' => $overview->kind === $kind,
            ], PageKind::cases()),
        ];
    }

    /**
     * The intro under the heading: what the screen is for, and how far the site is, in the words of the list.
     */
    private static function intro(MetaOverview $overview, string $words): string
    {
        return self::text('intro.lead').' '.match (true) {
            $overview->shown() === 0 => self::text('intro.none'.$words),
            $overview->finished() => self::choice('intro.finished'.$words, $overview->shown()),
            default => self::choice('intro.points'.$words, $overview->points()),
        };
    }

    /**
     * A page in the list: its name and address, and the bars of its title and description, or why Google does not
     * show it. It opens the page beside the list and keeps the filter and the progress of the round.
     *
     * @return array<string, mixed>
     */
    private static function row(MetaRow $row, MetaOverview $overview, Collections $collections): array
    {
        $measure = $row->measure;

        return [
            'name' => CollectionName::page($collections, $row->name, $row->collection, Locale::launcher()),
            'path' => $row->path?->value,
            'url' => MetaLinks::screen($overview->filter, $row->id, $overview->done, panel: true, kind: $overview->kind),
            'open' => $overview->panel?->row->id === $row->id,
            'absent' => self::absent($row, 'list.absent'),
            'bars' => $measure->shown() ? [self::bar('title', $measure->title), self::bar('description', $measure->description)] : [],
        ];
    }

    /**
     * Why Google does not show a page or an article, under the key of the list or the panel; null while it shows it.
     */
    private static function absent(MetaRow $row, string $key): ?string
    {
        $reason = $row->measure->notShown;

        return match (true) {
            $reason === null => null,
            $row->collection === null => self::text($key.'.'.$reason->value),
            default => self::text($key.'_article.'.($row->takenOff ? 'taken_off' : $reason->value)),
        };
    }

    /**
     * The page open beside the list: its place in the round or why it opens on its own, what Google shows of it, the
     * fields with their bars, a proposed description, saving and passing it by.
     *
     * @return array<string, mixed>
     */
    private static function panel(MetaOverview $overview, MetaPanel $panel): array
    {
        $row = $panel->row;
        $measure = $row->measure;
        $place = $panel->place;
        $limits = self::limits();

        $followsDescription = $panel->ownDescription === null && $panel->fallbackDescription !== null;

        return [
            'name' => Emphasis::plain($row->name),
            'place' => $place === null ? null : [
                'label' => self::text($overview->kind === PageKind::Article ? 'panel.place_article' : 'panel.place', ['position' => $place->position, 'total' => $place->total]),
                'done' => self::text('panel.done', ['done' => $place->done, 'total' => $place->total]),
                'segments' => $place->total <= self::SEGMENTS ? self::segments($place) : null,
                'fill' => (int) round($place->done / $place->total * 100),
            ],
            'single' => $place === null ? (self::absent($row, 'panel.single') ?? self::text('panel.single.ok')) : null,
            'address' => GoogleResult::address($panel->meta->canonical),
            'shownTitle' => $panel->meta->title,
            'description' => $panel->meta->description,
            'ownTitle' => $panel->ownTitle,
            'ownDescription' => $panel->ownDescription,
            'fallback' => $panel->fallbackTitle,
            'descriptionFallback' => $panel->fallbackDescription,
            'fields' => [
                'title' => self::field('title', $measure->title),
                'description' => self::field('description', $measure->description, $followsDescription),
            ],
            'suggestion' => $panel->suggestion === null ? null : [
                'heading' => self::text('panel.suggestion.'.$panel->suggestion->origin->value),
                'text' => $panel->suggestion->text,
                'fits' => self::text('panel.suggestion.fits', [
                    'count' => MeasureMeta::run(MetaField::Description, $panel->suggestion->text)->length,
                ]),
            ],
            'url' => MetaLinks::update($row->id),
            'kind' => MetaLinks::kindWord($overview->kind),
            'filter' => $overview->filter->value,
            'done' => $overview->done,
            'save' => self::text($place === null ? 'panel.save' : 'panel.save_next'),
            'skipUrl' => $place === null || $place->left() <= 1 ? null : MetaLinks::screen(
                $overview->filter,
                $place->next,
                $place->next === null ? 0 : $overview->done,
                panel: true,
                kind: $overview->kind,
            ),
            'config' => [
                'fallback' => $panel->fallbackTitle,
                'descriptionFallback' => $panel->fallbackDescription,
                'limits' => $limits,
                'warn' => [
                    'title' => MetaField::Title->warnAbove(),
                    'description' => MetaField::Description->warnAbove(),
                ],
                'texts' => [
                    'count' => self::text('panel.count'),
                    'description_fallback' => self::text('panel.count_fallback_description'),
                    'empty' => self::text('panel.preview_empty'),
                    'fields' => ['title' => self::text('bar.title'), 'description' => self::text('bar.description')],
                    'said' => [
                        'missing' => self::text('bar.missing'),
                        'long' => self::text('bar.long'),
                        'near' => self::text('bar.near'),
                        'fits' => self::text('bar.fits'),
                    ],
                ],
            ],
        ];
    }

    /**
     * A field of the panel: its counter (":count / :limit", only for the eye, with where the text comes from while it
     * follows the summary of an article) and its bar, which says it in words.
     *
     * @param  'title'|'description'  $name
     * @return array<string, mixed>
     */
    private static function field(string $name, MetaLength $length, bool $follows = false): array
    {
        return [
            'count' => self::text($follows ? 'panel.count_fallback_description' : 'panel.count', ['count' => $length->length, 'limit' => $length->limit]),
            'state' => match (true) {
                $length->missing => 'ontbreekt',
                $length->tooLong => 'te-lang',
                default => null,
            },
            'bar' => self::bar($name, $length),
        ];
    }

    /**
     * How a text measures up as a bar: red when it is missing or too long (the whole bar), amber near the limit, green
     * otherwise, and in words for whoever does not see the colour.
     *
     * @param  'title'|'description'  $name
     * @return array{tone: string, fill: int, said: string}
     */
    private static function bar(string $name, MetaLength $length): array
    {
        $state = match (true) {
            $length->missing => 'missing',
            $length->tooLong => 'long',
            $length->nearLimit => 'near',
            default => 'fits',
        };

        return [
            'tone' => match ($state) {
                'missing' => 'ontbreekt',
                'long' => 'te-lang',
                'near' => 'krap',
                'fits' => 'past',
            },
            'fill' => $length->missing || $length->tooLong ? 100 : (int) round($length->length / $length->limit * 100),
            'said' => self::text('bar.'.$state, ['field' => self::text('bar.'.$name), 'count' => $length->length, 'limit' => $length->limit]),
        ];
    }

    /**
     * A mark per point of the round: put in order, the open one, or still to come (or passed by).
     *
     * @return list<string>
     */
    private static function segments(MetaRoundPlace $place): array
    {
        return array_map(static fn (int $point): string => match (true) {
            $point <= $place->done => 'gedaan',
            $point === $place->position => 'actief',
            default => '',
        }, range(1, $place->total));
    }

    /**
     * "Wat je nu kunt doen" on a finished screen: the other screens of Vindbaarheid the editor opens with open points,
     * each with its number, so the block shows only once a line has a real number behind it. Alt-teksten joins with
     * the images without one, Redirects with the addresses where visitors found a dead door.
     *
     * @param  list<Screen>  $screens
     * @return list<array{label: string, text: string, url: string}>
     */
    private static function nextSteps(array $screens): array
    {
        $steps = [];
        $images = in_array(Screen::AltTexts, $screens, true) ? CountImagesWithoutAlt::run() : 0;

        if ($images > 0) {
            $steps[] = [
                'label' => Screen::AltTexts->label(),
                'text' => self::choice('finished.steps.alt_texts', $images),
                'url' => Menu::url(Screen::AltTexts),
            ];
        }

        $doors = in_array(Screen::Redirects, $screens, true) ? CountNotFoundDoors::run() : 0;

        if ($doors > 0) {
            $steps[] = [
                'label' => Screen::Redirects->label(),
                'text' => self::choice('finished.steps.redirects', $doors),
                'url' => Menu::url(Screen::Redirects),
            ];
        }

        return $steps;
    }

    /**
     * @return array{title: int, description: int}
     */
    private static function limits(): array
    {
        return [
            'title' => MetaField::Title->limit(),
            'description' => MetaField::Description->limit(),
        ];
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::meta.'.$key, $replace, Locale::launcher());
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function choice(string $key, int $count, array $replace = []): string
    {
        return trans_choice('made-cms-package::meta.'.$key, $count, ['count' => $count, ...$replace], Locale::launcher());
    }
}
