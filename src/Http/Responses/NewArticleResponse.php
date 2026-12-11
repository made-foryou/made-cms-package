<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\ArticleSummary;
use Made\CmsPackage\Content\Data\Categories;
use Made\CmsPackage\Content\Data\ShareImage;
use Made\CmsPackage\Content\Enums\ShareImageRefusal;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\ArticleSketch;
use Made\CmsPackage\Http\Cms\CategoryChoice;
use Made\CmsPackage\Http\Cms\NewsLinks;
use Made\CmsPackage\Http\Cms\PhotoField;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * The steps of a new article (design 5.1–5.4): its title, address and category, then its photo and summary beside a
 * sketch of the article in the list of the site. One form, one step at a time by cms.js; the photo field and the sketch follow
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
     * @param  Categories  $categories  the categories of the collection (ListCategories); none asks no category
     */
    public static function make(Editor $editor, array $screens, Page $overview, ?int $photoId, ?MediaFolder $folder, Categories $categories, ?ShareImage $siteImage): Response
    {
        $locale = Locale::launcher();
        $path = $overview->route?->path;
        $prefix = $path === null || $path === '/' ? '' : $path;
        $file = PhotoField::file($photoId);
        $photo = PhotoField::make(
            name: 'photo',
            id: 'made-cms-foto',
            texts: ['news.new.photo', 'pages.show.share'],
            place: (string) __('made-cms-package::news.new.title', [], $locale),
            value: $photoId,
            file: $file,
            refusal: $photoId === null ? null : ShareImageRefusal::of($file?->kind, $file?->mime),
            folder: $folder,
            screens: $screens,
            measures: true,
            fallbackNotice: $siteImage === null ? null : 'default',
        );
        $title = old('title');
        $summary = old('summary');

        return Shell::respond('made-cms-package-launcher::cms.news.create', $editor, $screens, Screen::News, [
            'storeUrl' => NewsLinks::store(),
            'indexUrl' => NewsLinks::index(),
            'host' => Site::host(),
            'prefix' => $prefix,
            'listPath' => $prefix === '' ? '/' : $prefix,
            'steps' => self::STEPS,
            'photo' => $photo,
            'sketch' => ArticleSketch::make(
                photo: $photo,
                file: $file,
                title: is_string($title) ? $title : '',
                date: (string) __('made-cms-package::news.new.listing.sketch_date', [], $locale),
                summary: is_string($summary) ? $summary : '',
                titleField: 'title',
            ),
            'summaryLimit' => ArticleSummary::maxLength(),
            'category' => self::category($categories, $locale),
        ]);
    }

    /**
     * The choice of a category in the first step (design 5.1): the categories in their order, the one used most
     * chosen, "Geen categorie" last, and what the editor chose before a refusal; null without a category.
     *
     * @return array{options: list<array{value: string, label: string, chosen: bool}>, hint: string}|null
     */
    private static function category(Categories $categories, string $locale): ?array
    {
        if ($categories->isEmpty()) {
            return null;
        }

        $old = old(CategoryChoice::FIELD);
        $mostUsed = CategoryChoice::mostUsed($categories);

        return [
            'options' => CategoryChoice::options($categories, is_string($old) ? $old : CategoryChoice::start($categories), $locale),
            'hint' => $mostUsed === null
                ? (string) __('made-cms-package::news.new.name.category_hint', [], $locale)
                : (string) __('made-cms-package::news.new.name.category_hint_most_used', ['name' => $mostUsed->name], $locale),
        ];
    }
}
