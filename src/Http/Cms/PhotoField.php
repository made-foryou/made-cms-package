<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Actions\FindMedia;
use Made\CmsPackage\Content\Actions\MeasureShareImage;
use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Enums\ShareImageRefusal;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Support\Locale;

/**
 * The field of one photo of the media library: the partial `cms.partials.photo-field` with what make() gives as
 * `$photo`, and share.js. The share image of a page and the photo of a new article choose with it, from the picker, an
 * upload (with the crop step for its alt text) or a photo dragged onto it, so the hardest part (an upload the editor
 * chose past, the alt text after an upload, a crop, finishing before sending) lives once.
 *
 * Its texts come from one group in lang/ (`pages.show.share`, `news.new.photo`), its warnings from `notices` in it; why
 * a file is refused is the same for every field (`pages.errors.share_image_*`), as `ShareImageRefusal::of()` is.
 *
 * @phpstan-import-type Field from UploadField
 *
 * @phpstan-type Notice array{tone: string, title: string, text: string, link: array{text: string, href: string}|null}
 * @phpstan-type Photo array{
 *     name: string,
 *     id: string,
 *     value: int|null,
 *     file: array<string, mixed>|null,
 *     shown: bool,
 *     texts: array<string, string>,
 *     notices: list<Notice>,
 *     upload: Field,
 *     picker: array<string, mixed>,
 *     crop: array<string, mixed>,
 *     script: string,
 *     config: array<string, mixed>,
 * }
 */
final class PhotoField
{
    /**
     * What the partial and share.js need. The config goes as JSON on the element with data-share around the field: the
     * id it holds and its file, why that file cannot be the photo, the default image a shared link shows instead, where
     * a missing alt text is filled in, the measures of a shared link and the texts.
     *
     * @param  string  $name  the name of its value in the form: the id of the file, empty for none
     * @param  string  $id  the id its label and its parts start with
     * @param  string|list<string>  $texts  the group of its texts in lang/, with its warnings under `notices`; or groups,
     *                                      its own words first, each text from the first that has it (CardWords::groups())
     * @param  string  $place  where the photo goes, as the picker says it
     * @param  int|null  $value  the id it holds, also of a file that is gone
     * @param  MediaFile|null  $file  the file of that id; null when it is gone or there is none
     * @param  ShareImageRefusal|null  $refusal  why the file cannot be the photo (ShareImageRefusal::of())
     * @param  list<Screen>  $screens  the screens of the editor: the alt text and moving in the crop step follow them
     * @param  bool  $measures  whether it warns as a shared link shows the photo: too small or cut away
     *                          (MeasureShareImage), and without a photo, what a link shows instead
     * @param  string|null  $fallback  the address of the image its preview shows without one: what a shared link shows
     *                                 instead, where the preview is that link; null for none
     * @param  string|null  $fallbackNotice  the key in `notices` of what a field that measures says without a photo,
     *                                       also when its preview shows nothing of it (the photo of an article,
     *                                       which a shared link shows without a share image); null: `default` with
     *                                       a fallback, else `none`
     * @return Photo
     */
    public static function make(
        string $name,
        string $id,
        string|array $texts,
        string $place,
        ?int $value,
        ?MediaFile $file,
        ?ShareImageRefusal $refusal,
        ?MediaFolder $folder,
        array $screens,
        bool $measures = false,
        ?string $fallback = null,
        ?string $fallbackNotice = null,
    ): array {
        $details = $file === null ? null : MediaDetails::of($file);
        $words = self::texts($texts, $place);
        $altWhere = MissingAltLinks::screen($screens);
        $altUrl = MissingAltLinks::pattern($screens);
        $instead = $fallbackNotice ?? ($fallback === null ? null : 'default');

        return [
            'name' => $name,
            'id' => $id,
            'value' => $value,
            'file' => $details,
            'shown' => $details !== null && $refusal === null,
            'texts' => $words,
            'notices' => self::notices($file, $details, $refusal, $measures, $instead, $altWhere, $altUrl, $words),
            'upload' => UploadField::image($folder, crop: true),
            'picker' => MediaBrowser::picker($folder),
            'crop' => CropStep::make(moves: in_array(Screen::Media, $screens, true)),
            'script' => LauncherAssetController::url('share.js'),
            'config' => [
                'value' => $value,
                'file' => $details,
                'refusal' => $refusal?->value,
                'fallback' => $fallback,
                'fallback_notice' => $instead,
                'alt_where' => $altWhere?->value,
                'alt_url' => $altUrl,
                'fit' => $measures ? [
                    'width' => MeasureShareImage::WIDTH,
                    'height' => MeasureShareImage::HEIGHT,
                    'min_width' => MeasureShareImage::MIN_WIDTH,
                    'min_height' => MeasureShareImage::MIN_HEIGHT,
                    'tolerance' => MeasureShareImage::TOLERANCE,
                ] : null,
                'texts' => $words,
            ],
        ];
    }

    /**
     * The file of the id a field holds: null for none, for one that is gone, and while the media disk gives no address
     * (reported), so the field still shows and only the photo is missing.
     */
    public static function file(?int $id): ?MediaFile
    {
        if ($id === null) {
            return null;
        }

        try {
            return FindMedia::run([$id])->find($id);
        } catch (MediaDiskNotUsable $unusable) {
            report($unusable);

            return null;
        }
    }

    /**
     * What the field warns about, in the order share.js gives it: a file that cannot be the photo; else, when it
     * measures, a small image or how much of another shape a link cuts away; and a missing alt text. Without a photo it
     * warns only when it measures: what a link shows instead (`$instead`, a key of its notices), or that it shows none.
     *
     * @param  array<string, mixed>|null  $details
     * @param  array<string, string>  $texts
     * @return list<Notice>
     */
    private static function notices(?MediaFile $file, ?array $details, ?ShareImageRefusal $refusal, bool $measures, ?string $instead, ?Screen $altWhere, ?string $altUrl, array $texts): array
    {
        if ($refusal !== null) {
            return [self::notice('let', $texts['unusable_title'], $texts['refusal_'.$refusal->value])];
        }

        if ($file === null || $details === null) {
            return match (true) {
                ! $measures => [],
                $instead !== null => [self::notice('', '', $texts[$instead] ?? '')],
                default => [self::notice('let', '', $texts['none'])],
            };
        }

        $croppable = ($details['croppable'] ?? false) === true;
        $notices = [];
        $fit = $measures ? MeasureShareImage::run($file->width, $file->height) : null;

        if ($fit?->tooSmall === true) {
            $notices[] = self::notice('let', $texts['small_title'], strtr($texts['small'], [':width' => (string) $file->width, ':height' => (string) $file->height]));
        } elseif ($fit !== null && $fit->cut > 0) {
            $cut = strtr($texts['cut_'.($fit->axis ?? 'y')], [':cut' => (string) $fit->cut]);
            $notices[] = self::notice('let', $texts['cut_title'], implode(' ', array_filter([$cut, $croppable ? $texts['cut_crop'] : null, $texts['go_on']])));
        }

        // A photo left without an alt text on purpose (decorative) is no task.
        if (Str::squish((string) $file->alt) === '' && ! $file->decorative) {
            $notices[] = self::notice(
                'let',
                $texts['alt_title'],
                match (true) {
                    $altWhere === Screen::AltTexts => $texts['alt_alt_texts'],
                    $altWhere === null && $croppable => $texts['alt_crop'],
                    default => $texts['alt'],
                },
                $altUrl === null ? null : ['text' => $texts['alt_link'], 'href' => str_replace(':media', (string) $file->id, $altUrl)],
            );
        }

        return $notices;
    }

    /**
     * @param  ''|'let'  $tone  the colour of its dot: the accent, or amber for something to look at
     * @param  array{text: string, href: string}|null  $link
     * @return Notice
     */
    private static function notice(string $tone, string $title, string $text, ?array $link = null): array
    {
        return ['tone' => $tone, 'title' => $title, 'text' => $text, 'link' => $link];
    }

    /**
     * The texts of the field, which share.js fills in too: those of its group, its warnings, and the reasons a file is
     * refused. Of more than one group each text comes from the first that has it.
     *
     * @param  string|list<string>  $groups
     * @return array<string, string>
     */
    private static function texts(string|array $groups, string $place): array
    {
        $locale = Locale::launcher();
        $groups = is_string($groups) ? [$groups] : $groups;
        $notices = [];

        foreach (array_reverse($groups) as $group) {
            $own = __('made-cms-package::'.$group.'.notices', [], $locale);
            $notices = is_array($own) ? [...$notices, ...array_map(strval(...), $own)] : $notices;
        }

        $text = static function (string $key) use ($groups, $locale): string {
            foreach ($groups as $group) {
                if (Lang::has('made-cms-package::'.$group.'.'.$key, $locale)) {
                    return (string) __('made-cms-package::'.$group.'.'.$key, [], $locale);
                }
            }

            return (string) __('made-cms-package::'.$groups[0].'.'.$key, [], $locale);
        };
        $refusals = [];

        foreach (ShareImageRefusal::cases() as $refusal) {
            $refusals['refusal_'.$refusal->value] = (string) __('made-cms-package::pages.errors.share_image_'.$refusal->value, [], $locale);
        }

        return [
            ...$notices,
            ...$refusals,
            'label' => $text('label'),
            'hint' => $text('hint'),
            'empty' => $text('empty'),
            'meta' => $text('meta'),
            'alt_line' => $text('alt'),
            'no_alt_line' => $text('no_alt'),
            'decorative_line' => $text('decorative'),
            'pick' => $text('pick'),
            'upload' => $text('upload'),
            'crop' => $text('crop'),
            'remove' => $text('remove'),
            'cancel' => $text('cancel'),
            'field' => $text('label'),
            'place' => $place,
        ];
    }
}
