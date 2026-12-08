<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\FindMedia;
use Made\CmsPackage\Content\Data\ArticleSummary;
use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Enums\ShareImageRefusal;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\NewsLinks;
use Made\CmsPackage\Http\Cms\PhotoField;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * The steps of a new article (design 5.1–5.4): its title and address, then its photo and summary beside a sketch of
 * the article in the list of the site. One form, one step at a time by cms.js; the photo field and the sketch follow
 * share.js, which sends the form once an upload is in.
 */
final class NewArticleResponse
{
    /** The steps before Klaar. */
    public const int STEPS = 2;

    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  Page  $overview  the page that lists the articles, with its address
     * @param  int|null  $photoId  the photo the editor chose before a refusal
     * @param  MediaFolder|null  $folder  the folder an upload goes into (MediaFolderMemory)
     */
    public static function make(Editor $editor, array $screens, Page $overview, ?int $photoId, ?MediaFolder $folder): Response
    {
        $locale = Locale::launcher();
        $path = $overview->route?->path;
        $prefix = $path === null || $path === '/' ? '' : $path;
        $file = $photoId === null ? null : self::file($photoId);
        $photo = PhotoField::make(
            name: 'photo',
            id: 'made-cms-foto',
            texts: 'news.new.photo',
            place: (string) __('made-cms-package::news.new.title', [], $locale),
            value: $photoId,
            file: $file,
            refusal: $photoId === null ? null : ShareImageRefusal::of($file?->kind, $file?->mime),
            folder: $folder,
            screens: $screens,
        );
        $title = old('title');

        return Shell::respond('made-cms-package-launcher::cms.news.create', $editor, $screens, Screen::News, [
            'storeUrl' => NewsLinks::store(),
            'indexUrl' => NewsLinks::index(),
            'host' => Site::host(),
            'prefix' => $prefix,
            'listPath' => $prefix === '' ? '/' : $prefix,
            'steps' => self::STEPS,
            'photo' => $photo,
            'sketch' => [
                'preview' => $photo['shown'] && $file !== null ? ($file->thumb ?? $file->url) : null,
                'title' => Emphasis::parts(is_string($title) ? $title : ''),
                'config' => [
                    ...$photo['config'],
                    'submit' => 'always',
                    'follow' => ['title' => 'title', 'description' => 'summary', 'emphasis' => self::emphasis()],
                    'focal' => true,
                ],
            ],
            'summaryLimit' => ArticleSummary::maxLength(),
        ]);
    }

    /**
     * The pattern of emphasis as a script reads it: Content\Strips\Emphasis without the delimiters of PHP.
     */
    private static function emphasis(): string
    {
        return (string) preg_replace('~^/\(\*UCP\)(.*)/u$~', '$1', Emphasis::PATTERN);
    }

    private static function file(int $id): ?MediaFile
    {
        try {
            return FindMedia::run([$id])->find($id);
        } catch (MediaDiskNotUsable $unusable) {
            report($unusable);

            return null;
        }
    }
}
