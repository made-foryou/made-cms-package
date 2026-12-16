<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Data\WhatsNew;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\DraftChanges;
use Made\CmsPackage\Content\Data\EditableStrips;
use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\StripType;
use Made\CmsPackage\Http\Cms\CropStep;
use Made\CmsPackage\Http\Cms\EditExits;
use Made\CmsPackage\Http\Cms\MediaBrowser;
use Made\CmsPackage\Http\Cms\PageScreen;
use Made\CmsPackage\Http\Cms\ReleaseNoteCards;
use Made\CmsPackage\Http\Cms\ScreenName;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Cms\SiteAddress;
use Made\CmsPackage\Http\Cms\StripPreview;
use Made\CmsPackage\Http\Cms\UploadField;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Http\Middleware\ResolvePage;
use Made\CmsPackage\Support\Locale;

/**
 * The edit shell of a page: the site in the edit mode in a frame of the same origin, with a bar and a side panel.
 */
final class EditPageResponse
{
    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  WhatsNew  $whatsNew  what is new for the editor (DescribeWhatsNew): the line in the bar while there is news, and the panel, always there because the account menu opens it
     * @param  list<StripType>  $types  the strip types an editor can add to this page (ListAllowedStripTypes)
     * @param  bool  $headingLevels  whether the editor chooses the level of a heading (Visitor::choosesHeadingLevels)
     * @param  MediaFolder|null  $folder  the folder the editor chose last in the picker (MediaFolderMemory); null for "Alle bestanden"
     * @param  string|null  $chosen  the id of the strip the shell opens with chosen; one it cannot choose opens the structure
     * @param  bool  $headings  whether the shell opens at the overview Koppen, which only an editor who chooses levels has
     */
    public static function make(Editor $editor, array $screens, WhatsNew $whatsNew, Page $page, EditableStrips $strips, DraftChanges $changes, array $types, bool $headingLevels, ?MediaFolder $folder = null, ?string $chosen = null, bool $headings = false): Response
    {
        $locale = Locale::launcher();
        $t = fn (string $key, array $replace = []): string => (string) __('made-cms-package::cms.edit.'.$key, $replace, $locale);
        $base = request()->getBaseUrl();
        $draft = DraftResponse::data($changes, $page);
        $screen = PageScreen::of($page);
        // The way back names the screen of the page: Pagina's, or the news by the label the site gives its collection.
        $back = ['screen' => ScreenName::of($screen)];
        $pagesUrl = PageScreen::url($page);
        $exits = EditExits::of($page)->toArray();
        $site = SiteAddress::of($page);
        // The shell names the page as a visitor reads it: the title of an article may hold emphasis.
        $title = Emphasis::plain($page->title);
        // The media element uploads a photo into the folder the editor chose last in the picker, the element of a file
        // field a file of its kinds.
        $upload = UploadField::image($folder);
        // The picker of a link offers the articles only on a site with a collection.
        $articles = app(Collections::class)->first() !== null;
        $uploadFiles = array_filter([
            'document' => UploadField::file($folder, MediaKind::Document),
            'video' => UploadField::file($folder, MediaKind::Video),
            'file' => UploadField::file($folder, MediaKind::Document, MediaKind::Video),
        ]);

        return Shell::respond('made-cms-package-launcher::cms.edit', $editor, $screens, $screen, [
            'page' => [
                'title' => $title,
                'status' => $page->status->value,
                'live' => $page->status === PageStatus::Published,
            ],
            'draft' => $draft,
            'counts' => PageStripsResponse::counts($strips),
            'pagesUrl' => $pagesUrl,
            'pagesText' => $t($screen->value, $back),
            'pagesLabel' => $t($screen->value.'_label', $back),
            'scheduleUrl' => PageScreen::schedule($page),
            'stopUrl' => $exits['stop'],
            // A relative address keeps the frame on the origin of the shell, whatever app.url says.
            'frameUrl' => $site === null ? null : $site.'?'.ResolvePage::QUERY.'='.ResolvePage::EDIT,
            'previewUrl' => $site === null ? null : $site.'?'.ResolvePage::QUERY.'='.ResolvePage::PREVIEW,
            'editScript' => LauncherAssetController::url('edit.js'),
            'panelScript' => LauncherAssetController::url('panel.js'),
            'barScript' => LauncherAssetController::url('bar.js'),
            'structureScript' => LauncherAssetController::url('structure.js'),
            'upload' => $upload,
            'uploadFiles' => $uploadFiles,
            'uploadScript' => $upload['script'],
            // "Kiezen uit media" opens the picker in the folder the editor chose last.
            'picker' => MediaBrowser::picker($folder),
            // "Bijsnijden" and an upload in the picker open the crop step; moving a file is for the library's editors.
            'crop' => CropStep::make(in_array(Screen::Media, $screens, true)),
            // The picker of a link: one dialog in the shell, which the Link fields of the panel open. A document can be
            // uploaded there when the library takes documents.
            'linkPicker' => ['articles' => $articles, 'upload' => $uploadFiles['document'] ?? null],
            'linkPickerScript' => LauncherAssetController::url('link-picker.js'),
            // The tab Koppen is only UI, for whoever chooses the level of a heading.
            'headingLevels' => $headingLevels,
            'headingsScript' => $headingLevels ? LauncherAssetController::url('headings.js') : null,
            // Whoever logs in on the site never passes Start: the bar says that the CMS was updated while there is news.
            'whatsNewBar' => ReleaseNoteCards::bar($whatsNew),
            'config' => [
                // The side panel and the bar talk JSON with the server, so the shell and the site in its frame stay loaded.
                'csrf_token' => csrf_token(),
                'urls' => [
                    'strips' => $base.route('made-cms-package.pages.strips.store', ['page' => $page], false),
                    'strip' => $base.route('made-cms-package.pages.strips.show', ['page' => $page, 'strip' => ':strip'], false),
                    'draft' => $base.route('made-cms-package.pages.draft.show', ['page' => $page], false),
                    'publish' => $base.route('made-cms-package.pages.publish', ['page' => $page], false),
                    'pages' => $pagesUrl,
                    'link_target' => $base.route('made-cms-package.pages.links.target', ['page' => $page], false),
                    'link_articles' => $articles ? $base.route('made-cms-package.pages.links.articles', ['page' => $page], false) : null,
                    // The documents a link can go to come from the list of Media, which opens for whoever edits a page.
                    'media_files' => $base.route('made-cms-package.media.files', [], false),
                ],
                // Where "Bewerken stoppen" leads: the page as visitors see it (never the edit mode), or the pages screen
                // when visitors do not see it; after publishing, the page is on the site.
                'exits' => $exits,
                'draft' => $draft,
                // Every strip of the working copy in its stored order: its place is the position the endpoints take.
                'strips' => PageStripsResponse::strips($strips),
                'counts' => PageStripsResponse::counts($strips),
                // The strip to choose at once: only one of the working copy whose type the catalogue has, as the
                // structure opens only those.
                'chosen' => self::choosable($strips, $chosen),
                // The view to open at once: the overview Koppen, only for an editor who has its tab.
                'view' => $headings && $headingLevels ? 'headings' : null,
                'types' => array_map(static fn (StripType $type): array => [
                    'key' => $type->key(),
                    'label' => $type->label(),
                    'description' => $type->description(),
                    'fields' => trans_choice('made-cms-package::cms.edit.fields', count($type->fields()), [], $locale),
                    'category' => $type->category(),
                    'preview' => StripPreview::of($type->preview()),
                ], $types),
                'page' => ['title' => $title],
                // The folder the picker opens in and the uploads of the panel go into, until the editor opens another.
                'folder' => $folder === null ? null : ['id' => $folder->id, 'name' => $folder->name],
                // Only UI: the strip Actions keep the level of a heading for an editor who does not choose it.
                'heading_levels' => $headingLevels,
                'texts' => [
                    'position' => $t('position'),
                    'unknown' => $t('unknown'),
                    'missing' => $t('missing'),
                    'missing_anchor' => $t('missing_anchor'),
                    'hidden' => $t('hidden'),
                    'panel' => self::panelTexts($locale),
                    'structure' => self::texts('cms.edit.structure_texts', $locale),
                    'link' => [
                        ...self::texts('cms.edit.link_picker.texts', $locale),
                        'label' => $t('link_target.label'),
                        'change' => $t('link_picker.change'),
                        'choose' => $t('link_picker.choose'),
                        'gone' => $t('link_target.gone'),
                        'gone_sub' => $t('link_target.gone_sub'),
                        'nothing' => $t('link_picker.nothing'),
                        'nothing_hint' => $t('link_picker.nothing_hint'),
                    ],
                    'bar' => [
                        'live' => (string) __('made-cms-package::pages.status.'.PageStatus::Published->value, [], $locale),
                        'draft' => (string) __('made-cms-package::pages.status.'.PageStatus::Draft->value, [], $locale),
                        ...array_diff_key(self::texts('cms.edit.bar_texts', $locale), ['news_waiting' => true]),
                        'pages_waiting' => $t('bar_texts.'.$screen->value.'_waiting', $back),
                    ],
                    ...($headingLevels ? ['headings' => self::headingTexts($locale)] : []),
                ],
            ],
        ], whatsNew: $whatsNew, offersWhatsNew: true);
    }

    /**
     * The texts the side panel fills in itself (counts, names of items, the state of saving); the fixed ones are in
     * the templates of the view.
     *
     * @return array<string, string>
     */
    private static function panelTexts(string $locale): array
    {
        return self::texts('cms.edit.panel_texts', $locale);
    }

    /**
     * The texts the overview of the headings fills in (sources, signals, counts), with the name of every level as its
     * badge shows it: "H1" to "H6", and "span" for a heading at "Geen kop".
     *
     * @return array<string, mixed>
     */
    private static function headingTexts(string $locale): array
    {
        $texts = self::texts('cms.edit.headings_texts', $locale);
        $levels = [];

        foreach (Heading::TAGS as $tag) {
            $levels[$tag] = $tag === 'span'
                ? ($texts['span'] ?? $tag)
                : (string) __('made-cms-package::strips.heading.tags.'.$tag, [], $locale);
        }

        return [...$texts, 'levels' => $levels];
    }

    /**
     * @return array<string, string>
     */
    private static function texts(string $key, string $locale): array
    {
        $texts = __('made-cms-package::'.$key, [], $locale);

        return is_array($texts) ? array_map(strval(...), $texts) : [];
    }

    private static function choosable(EditableStrips $strips, ?string $chosen): ?string
    {
        foreach ($strips->strips as $strip) {
            if ($strip->id === $chosen && $strip->known) {
                return $chosen;
            }
        }

        return null;
    }
}
