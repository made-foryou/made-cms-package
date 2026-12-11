<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\FindMedia;
use Made\CmsPackage\Content\Actions\UpdateAltText;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\AltOverview;
use Made\CmsPackage\Content\Data\AltPanel;
use Made\CmsPackage\Content\Data\AltRoundPlace;
use Made\CmsPackage\Content\Data\AltRow;
use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Data\MediaFiles;
use Made\CmsPackage\Content\Data\MediaPlace;
use Made\CmsPackage\Content\Enums\AltFilter;
use Made\CmsPackage\Content\Enums\AltStanding;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Http\Cms\AltTextLinks;
use Made\CmsPackage\Http\Cms\CollectionName;
use Made\CmsPackage\Http\Cms\MediaDetails;
use Made\CmsPackage\Http\Cms\MediaLinks;
use Made\CmsPackage\Http\Cms\MediaPlaceNote;
use Made\CmsPackage\Http\Cms\Menu;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Support\Locale;

/**
 * The screen Alt-teksten (design 9.2, 17.4, 17.5, 17.14): the image to describe with where it is and the text around
 * it, its alt text with a proposal and the choice that it is decorative, the images that come next, or that all is in
 * order with the last ones described.
 */
final class AltTextsResponse
{
    /**
     * Up to this many images the progress is a mark per image, as in the design; more no one counts at a glance, so the
     * progress is one bar then.
     */
    public const int SEGMENTS = 12;

    /** The images "Hierna" shows. */
    public const int NEXT = 6;

    /** The images "Wil je er een nakijken?" shows. */
    public const int REVIEW = 6;

    /** The length an alt text keeps to: a screen reader reads it all, so longer is amber, never refused. */
    public const int ADVISED = 125;

    /** A proposal shorter than this says little: "mager". */
    public const int THIN = 40;

    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  array{name: string, standing: AltStanding}|null  $saved  the image just saved, which the panel says once (AltRedirect)
     */
    public static function make(Editor $editor, array $screens, AltOverview $overview, ?array $saved = null): Response
    {
        $next = $overview->next(self::NEXT);
        $finished = $overview->panel === null && $overview->finished();
        $review = $finished ? $overview->rows->lastDescribed(self::REVIEW) : [];
        $files = self::files([...($overview->panel === null ? [] : [$overview->panel->row]), ...$next, ...$review]);
        $library = in_array(Screen::Media, $screens, true);

        return Shell::respond('made-cms-package-launcher::cms.alt.index', $editor, $screens, Screen::AltTexts, [
            'screen' => Screen::AltTexts,
            'intro' => self::intro($overview),
            'screenUrl' => Menu::url(Screen::AltTexts),
            'anchor' => AltTextLinks::PANEL,
            'filters' => array_map(static fn (AltFilter $filter): array => [
                'value' => $filter->value,
                'label' => self::choice('filters.'.$filter->value, $overview->count($filter)),
                'pressed' => $filter === $overview->filter,
                'dot' => match ($filter) {
                    AltFilter::Missing, AltFilter::FileName => 'let',
                    AltFilter::Described => 'goed',
                    AltFilter::Decorative, AltFilter::All => null,
                },
            ], $overview->offered()),
            'openFile' => $overview->panel?->row->id,
            'done' => $overview->done,
            'panel' => $overview->panel === null ? null : self::panel($overview, $overview->panel, $files, $library),
            'next' => $next === [] ? null : [
                'left' => self::choice('next.left', $overview->left()).(array_filter($overview->next(PHP_INT_MAX), static fn (AltRow $row): bool => $row->isOrphan()) === [] ? '' : self::text('next.orphans')),
                'items' => array_map(static fn (AltRow $row): array => self::tile($row, $files, AltTextLinks::screen($overview->filter, $row->id, $overview->done, panel: true)), $next),
            ],
            'finished' => $finished ? self::finished($overview, $review, $files, $library) : null,
            'saved' => $saved === null ? null : self::text(match ($saved['standing']) {
                AltStanding::Decorative => 'panel.saved_decorative',
                AltStanding::Missing => 'panel.saved_missing',
                default => 'panel.saved',
            }, ['name' => $saved['name']]),
        ]);
    }

    /**
     * The files of these images; none when the media disk cannot be opened, so the screen still lets the editor
     * write (the disk is reported).
     *
     * @param  list<AltRow>  $rows
     */
    private static function files(array $rows): MediaFiles
    {
        try {
            return FindMedia::run(array_values(array_unique(array_map(static fn (AltRow $row): int => $row->id, $rows))));
        } catch (MediaDiskNotUsable $exception) {
            report($exception);

            return new MediaFiles;
        }
    }

    /**
     * The intro under the heading: what an alt text is for, and how far the site is.
     */
    private static function intro(AltOverview $overview): string
    {
        $missing = $overview->count(AltFilter::Missing);
        $named = $overview->count(AltFilter::FileName);

        return self::text('intro.lead').' '.match (true) {
            $overview->count(AltFilter::All) === 0 => self::text('intro.none'),
            $overview->finished() => self::choice('intro.finished', $overview->count(AltFilter::All)),
            default => implode(' ', array_filter([
                $missing > 0 ? self::choice('intro.missing', $missing) : null,
                $named > 0 ? self::choice('intro.file_name', $named) : null,
                self::text('intro.work'),
            ])),
        };
    }

    /**
     * The image open in the round: the image with where it is and the text around it, and the panel with its place,
     * its alt text, a proposal or why there is none, the choice that it is decorative, saving and passing it by.
     *
     * @return array<string, mixed>
     */
    private static function panel(AltOverview $overview, AltPanel $panel, MediaFiles $files, bool $library): array
    {
        $row = $panel->row;
        $file = $files->find($row->id);
        $place = $panel->place;
        // After a refusal the form comes back as it was sent (its hidden field done always is), else as stored.
        $sent = old('done') !== null;
        $typed = old('alt');
        $alt = $sent ? (is_string($typed) ? $typed : '') : $row->alt ?? '';
        $decorative = $sent ? old('decorative') !== null : $row->standing === AltStanding::Decorative;

        return [
            'id' => $row->id,
            'name' => self::fileName($row, $file),
            'image' => $file === null ? null : [
                'url' => $file->url,
                'srcset' => $file->srcset(),
                'width' => $file->width,
                'height' => $file->height,
                'meta' => MediaDetails::of($file)['meta'],
            ],
            'place' => $place === null ? null : [
                'label' => self::text('progress.place', ['position' => $place->position, 'total' => $place->total]),
                'done' => self::text('progress.done', ['done' => $place->done, 'total' => $place->total]),
                'segments' => $place->total <= self::SEGMENTS ? self::segments($place) : null,
                'fill' => (int) round($place->done / $place->total * 100),
            ],
            // Only a round of work is done image by image; a round to look over has its place, no progress.
            'progress' => $overview->filter?->isWork() === true && $place !== null,
            'single' => $place === null ? self::text('progress.single') : null,
            'places' => array_map(static fn (MediaPlace $item): array => [
                'page' => self::pageName($item->pageTitle, $item->pageCollection),
                'where' => $item->where,
                'note' => MediaPlaceNote::of($item, Locale::launcher()),
            ], $panel->places->places),
            'around' => $panel->around,
            'orphan' => ! $row->isOrphan() ? null : [
                'text' => $file?->folder === null ? self::text('image.orphan.no_folder') : self::text('image.orphan.folder', ['folder' => $file->folder]),
                'media' => $library ? MediaLinks::file($row->id) : null,
            ],
            'alt' => $alt,
            'decorative' => $decorative,
            'meter' => self::meter($alt, $decorative),
            'suggestion' => $panel->suggestion === null ? null : [
                'heading' => self::text('panel.suggestion.'.$panel->suggestion->origin->value),
                'text' => $panel->suggestion->text,
                'length' => self::text(
                    mb_strlen($panel->suggestion->text) < self::THIN ? 'panel.suggestion.thin' : 'panel.suggestion.fits',
                    ['count' => mb_strlen($panel->suggestion->text)],
                ),
            ],
            'none' => $row->standing === AltStanding::Missing && $panel->suggestion === null ? self::text('panel.none', ['name' => $row->name]) : null,
            'note' => match (count($row->pages)) {
                0 => self::text('panel.note.none'),
                1 => self::text('panel.note.one', ['page' => self::pageName((string) $row->firstPage, $row->firstPageCollection)]),
                default => self::choice('panel.note.many', count($row->pages)),
            },
            'url' => AltTextLinks::update($row->id),
            'filter' => $overview->filter?->value,
            'done' => $overview->done,
            'save' => self::text($place === null ? 'panel.save' : 'panel.save_next'),
            'skipUrl' => $place === null || $place->left() <= 1 ? null : AltTextLinks::screen(
                $overview->filter,
                $place->next,
                $place->next === null ? 0 : $overview->done,
                panel: true,
            ),
            'config' => [
                'advised' => self::ADVISED,
                'max' => UpdateAltText::MAX_LENGTH,
                'texts' => [
                    'count' => self::text('panel.count'),
                    'empty' => self::text('panel.meter.empty'),
                    'fits' => self::text('panel.meter.fits'),
                    'long' => self::text('panel.meter.long'),
                    'too_long' => self::text('panel.meter.too_long'),
                    'decorative' => self::text('panel.meter.decorative'),
                ],
            ],
        ];
    }

    /**
     * How the alt text measures up to the advised length, as the meter shows it before any typing: its counter, the
     * tone and fill of its bar and the words for whoever does not see the colour. cms.js follows the typing the same.
     *
     * @return array{count: string, state: string, tone: string, fill: int, said: string}
     */
    private static function meter(string $alt, bool $decorative): array
    {
        $length = mb_strlen(trim($alt));
        $state = match (true) {
            $decorative => 'decorative',
            $length === 0 => 'empty',
            $length > UpdateAltText::MAX_LENGTH => 'too_long',
            $length > self::ADVISED => 'long',
            default => 'fits',
        };
        $replace = ['count' => $length, 'limit' => self::ADVISED, 'max' => UpdateAltText::MAX_LENGTH];

        return [
            'count' => self::text('panel.count', $replace),
            'state' => $state === 'too_long' ? 'te-lang' : '',
            'tone' => match ($state) {
                'too_long' => 'te-lang',
                'long' => 'krap',
                'fits' => 'past',
                default => '',
            },
            'fill' => match ($state) {
                'too_long' => 100,
                'decorative', 'empty' => 0,
                default => min(100, (int) round($length / self::ADVISED * 100)),
            },
            'said' => self::text('panel.meter.'.$state, $replace),
        ];
    }

    /**
     * A mark per image of the round: put in order, the open one, or still to come (or passed by).
     *
     * @return list<string>
     */
    private static function segments(AltRoundPlace $place): array
    {
        return array_map(static fn (int $image): string => match (true) {
            $image <= $place->done => 'gedaan',
            $image === $place->position => 'actief',
            default => '',
        }, range(1, $place->total));
    }

    /**
     * An image shown small, with its name and the first page it is on, linking to it.
     *
     * @return array{name: string, thumb: string|null, page: string, url: string}
     */
    private static function tile(AltRow $row, MediaFiles $files, string $url): array
    {
        $file = $files->find($row->id);

        return [
            'name' => self::fileName($row, $file),
            'thumb' => $file?->thumb,
            'page' => $row->firstPage === null ? self::text('next.nowhere') : self::pageName($row->firstPage, $row->firstPageCollection),
            'url' => $url,
        ];
    }

    /**
     * All is in order (design 17.4): how many images are described and decorative, the way to Media, and the last
     * images described to look over.
     *
     * @param  list<AltRow>  $review
     * @return array<string, mixed>
     */
    private static function finished(AltOverview $overview, array $review, MediaFiles $files, bool $library): array
    {
        return [
            'text' => self::choice('finished.described', $overview->count(AltFilter::Described))
                .', '.self::choice('finished.decorative', $overview->count(AltFilter::Decorative)),
            'media' => $library ? Menu::url(Screen::Media) : null,
            'review' => $review === [] ? null : [
                'text' => self::choice('review.text', count($review)),
                'items' => array_map(static fn (AltRow $row): array => [
                    ...self::tile($row, $files, AltTextLinks::screen(AltFilter::of($row->standing), $row->id, panel: true)),
                    'alt' => $row->standing === AltStanding::Decorative ? self::text('review.decorative') : (string) $row->alt,
                    'label' => self::text('review.edit_label', ['name' => $row->name]),
                ], $review),
            ],
        ];
    }

    private static function fileName(AltRow $row, ?MediaFile $file): string
    {
        $extension = $file?->extension() ?? '';

        return $extension === '' ? $row->name : $row->name.'.'.$extension;
    }

    /**
     * The name of a page an image is on, an article after its collection.
     */
    private static function pageName(string $title, ?string $collection): string
    {
        return CollectionName::page(app(Collections::class), $title, $collection, Locale::launcher());
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::alt.'.$key, $replace, Locale::launcher());
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function choice(string $key, int $count, array $replace = []): string
    {
        return trans_choice('made-cms-package::alt.'.$key, $count, ['count' => $count, ...$replace], Locale::launcher());
    }
}
