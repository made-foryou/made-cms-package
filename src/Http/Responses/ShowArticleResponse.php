<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Made\CmsPackage\Access\Data\ScreenEditor;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\ArticleSummary;
use Made\CmsPackage\Content\Data\Categories;
use Made\CmsPackage\Content\Data\EditableStrip;
use Made\CmsPackage\Content\Data\EditableStrips;
use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Data\PageAttention;
use Made\CmsPackage\Content\Data\PageHistory;
use Made\CmsPackage\Content\Data\PageMedia;
use Made\CmsPackage\Content\Data\PageMeta;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageRemoval;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Data\RestoredVersion;
use Made\CmsPackage\Content\Data\ShareImageDescription;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Enums\ShareImageRefusal;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\AddressHint;
use Made\CmsPackage\Http\Cms\ArticleSketch;
use Made\CmsPackage\Http\Cms\AttentionCard;
use Made\CmsPackage\Http\Cms\CardWords;
use Made\CmsPackage\Http\Cms\CategoryChoice;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\GoogleCard;
use Made\CmsPackage\Http\Cms\NewsLinks;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Cms\PhotoField;
use Made\CmsPackage\Http\Cms\PublicationChange;
use Made\CmsPackage\Http\Cms\PublishCard;
use Made\CmsPackage\Http\Cms\RemovalCard;
use Made\CmsPackage\Http\Cms\ShareCard;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Cms\SiteAddress;
use Made\CmsPackage\Http\Cms\StripsCard;
use Made\CmsPackage\Http\Cms\VersionsCard;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\Site;

/**
 * One article (Nieuws 3.1–3.3, dark 4.1–4.3): its head with the pill and the way to the site, what it asks for
 * attention, when visitors see it, its basics, how it shows in the list, what is in it, how Google and a shared link
 * show it, its versions and deleting it, in the cards of the screen of a page and the words of an article
 * (CardWords::article()), with the article in short in the column "In het kort".
 *
 * @phpstan-import-type Photo from PhotoField
 */
final class ShowArticleResponse
{
    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  Page  $article  the article, with its address (FindArticle)
     * @param  Page|null  $overview  the page that lists the articles (FindOverviewPage); null while there is none
     * @param  PageAttention  $attention  what the article asks for attention (ListPageAttention)
     * @param  list<ScreenEditor>  $writers  the editors to choose as its writer (ListScreenEditors), its writer among them
     * @param  PageTree  $pages  the pages of the tree, for the menu of the shell
     * @param  PageRemoval  $removal  what deleting the article asks (DescribePageRemoval), with what points at it
     * @param  string|null  $removalStep  the step of deleting it that is open (RemovalAddress::step())
     * @param  int|string|null  $removalChoice  the destination chosen for its visitors (RemovalAddress::choice())
     * @param  PagePath|null  $formerAddress  the newest address it left that sends its visitors to it (FindFormerAddress)
     * @param  array{from: string, to: string, under: int}|null  $moved  where its basics moved it right before
     * @param  bool  $basicsSaved  the card "De basis" was saved right before
     * @param  int|null  $photoId  the photo in "In de lijst": the one chosen before a refusal, else that of the article
     * @param  bool  $listingSaved  the card "In de lijst" was saved right before
     * @param  EditableStrips  $strips  the strips of its working copy (ListEditableStrips)
     * @param  PageMedia  $media  the files on its working copy (ListPageMedia), to name a photo without an alt text
     * @param  PageMeta  $meta  what the head of the article tells Google now (DescribePageMeta)
     * @param  CarbonImmutable|null  $googleSeen  the last day Googlebot fetched the article (FindGooglebotVisit)
     * @param  string  $fallbackTitle  the title in Google while the article has none of its own (MakeFallbackTitle)
     * @param  string|null  $fallbackDescription  the description in Google while the article has none of its own: its
     *                                            summary, else the opening of its text (MakeFallbackDescription)
     * @param  bool  $metaSaved  the card of Google was saved right before
     * @param  ShareImageDescription  $share  the image a shared link to the article shows now (DescribeShareImage)
     * @param  MediaFolder|null  $folder  the folder the picker and the upload field start in (MediaFolderMemory)
     * @param  bool  $shareSaved  the card of a shared link was saved right before
     * @param  PageHistory  $history  the versions of the article (ListPageVersions)
     * @param  RestoredVersion|null  $restored  what putting a version back did right before
     * @param  array<int, string>  $names  the names of the author, of the editors who published and of who planned it, by id (NameEditors)
     * @param  PublicationChange|null  $publication  what the card "Publiceren" did right before
     * @param  Categories  $categories  the categories of its collection (ListCategories); none asks no category
     */
    public static function make(
        Editor $editor,
        array $screens,
        Page $article,
        ?Page $overview,
        PageAttention $attention,
        array $writers,
        PageTree $pages,
        PageRemoval $removal,
        ?string $removalStep,
        int|string|null $removalChoice,
        ?PagePath $formerAddress,
        ?array $moved,
        bool $basicsSaved,
        ?int $photoId,
        bool $listingSaved,
        EditableStrips $strips,
        PageMedia $media,
        PageMeta $meta,
        ?CarbonImmutable $googleSeen,
        string $fallbackTitle,
        ?string $fallbackDescription,
        bool $metaSaved,
        ShareImageDescription $share,
        ?MediaFolder $folder,
        bool $shareSaved,
        PageHistory $history,
        ?RestoredVersion $restored,
        array $names,
        ?PublicationChange $publication,
        Categories $categories,
    ): Response {
        $words = CardWords::article();
        $state = ArticleState::of($article->status, $article->publish_at);
        $path = $article->route?->path;
        $stored = PhotoField::file($article->photo_id);
        $chosen = $photoId === $article->photo_id ? $stored : PhotoField::file($photoId);
        $references = $removal->references;

        return Shell::respond('made-cms-package-launcher::cms.news.show', $editor, $screens, Screen::News, [
            'article' => [
                'title' => Emphasis::plain($article->title),
                'state' => $state->value,
                'stateLabel' => (string) __('made-cms-package::news.state.'.$state->value, [], Locale::launcher()),
                'live' => $state->isOnSite(),
            ],
            'address' => $path === null ? null : Site::host().$path,
            'viewUrl' => SiteAddress::of($article),
            'indexUrl' => NewsLinks::index(),
            'editUrl' => PageLinks::edit($article),
            'duplicateUrl' => PageLinks::duplicate($article),
            'listPath' => $overview?->route->path ?? '/',
            'words' => $words,
            'attention' => AttentionCard::make($article, $screens, $attention, $media, $words),
            'publish' => PublishCard::make($article, $history, $references, $names, $publication, $overview?->route->path ?? '/', $words),
            'basics' => [
                ...AddressHint::make($article, $screens, $references, $formerAddress, $moved, $words),
                'url' => NewsLinks::update($article),
                'title' => $article->title,
                'slug' => $article->slug,
                'categories' => self::categories($article, $categories),
                'writers' => self::writers($article, $writers, $words),
                'authorShown' => $article->author_shown,
                'saved' => $basicsSaved,
            ],
            'listing' => self::listing($article, $state, $screens, $photoId, $chosen, $folder, $listingSaved, $share, $words),
            'strips' => StripsCard::make($article, $strips),
            'stripsIntro' => $words->text('strips.intro'),
            'meta' => GoogleCard::make($article, $screens, $meta, $fallbackTitle, $metaSaved, $googleSeen, $words, sitemap: false, fallbackDescription: $fallbackDescription),
            'share' => ShareCard::make($article, $screens, $meta, $share, $folder, $shareSaved, $words),
            'versions' => VersionsCard::make($article, $history, $restored, $names, $words),
            'removal' => RemovalCard::make($article, $removal, $removalStep, $removalChoice, $words),
            'summary' => self::summary($article, $state, $strips, $names, $stored, $categories, $words),
        ], $pages);
    }

    /**
     * The column "In het kort" (design 3.1–3.3): where the article stands in one sentence, then its status, when it
     * appeared or appears, its category while it has one, its writer, whether it is featured, its photo and its strips.
     *
     * @param  array<int, string>  $names
     * @return array{line: string, facts: list<array{label: string, value: string}>, note: string}
     */
    private static function summary(Page $article, ArticleState $state, EditableStrips $strips, array $names, ?MediaFile $photo, Categories $categories, CardWords $words): array
    {
        $locale = Locale::launcher();
        $appeared = $article->dated_at ?? $article->published_at;
        $planned = $article->publish_at;
        $author = $article->author_id === null ? null : ($names[$article->author_id] ?? null);
        $fields = array_sum(array_map(static fn (EditableStrip $strip): int => $strip->fields, $strips->strips));
        // An article taken off the site keeps the day it appeared, also when it is planned to come back.
        $takenOff = ArticleState::takenOff($article->status, $article->dated_at);
        $dated = [$words->text('summary.dated'), $appeared === null ? $words->text('summary.unknown') : Day::date($appeared, $locale)];
        $category = $article->category_id === null ? null : $categories->find($article->category_id);

        [$line, $when] = match (true) {
            $state === ArticleState::Live => [
                self::liveLine($article->featured, $appeared, $words, $locale),
                $dated,
            ],
            $takenOff && $state === ArticleState::Planned && $planned !== null => [$words->text('summary.line.returns', ['moment' => Day::at($planned, $locale)]), $dated],
            $takenOff => [$words->text('summary.line.offline'), $dated],
            $state === ArticleState::Planned && $planned !== null => [
                $words->text('summary.line.planned', ['moment' => Day::at($planned, $locale)]),
                [$words->text('summary.appears'), Day::moment($planned, $locale)],
            ],
            default => [$words->text('summary.line.draft'), [$words->text('summary.appears'), $words->text('summary.not_chosen')]],
        };

        return [
            'line' => $line,
            'facts' => [
                ['label' => $words->text('summary.state'), 'value' => (string) __('made-cms-package::news.state.'.$state->value, [], $locale)],
                ['label' => $when[0], 'value' => $when[1]],
                ...($category === null ? [] : [['label' => $words->text('summary.category'), 'value' => $category->name]]),
                ['label' => $words->text('summary.author.label'), 'value' => match (true) {
                    $author === null => $words->text('summary.author.none'),
                    $article->author_shown => $author,
                    default => $words->text('summary.author.hidden', ['name' => $author]),
                }],
                ['label' => $words->text('summary.featured.label'), 'value' => $words->text($article->featured ? 'summary.featured.yes' : 'summary.featured.no')],
                ['label' => $words->text('summary.photo.label'), 'value' => self::photo($photo, $words)],
                ['label' => $words->text('summary.strips.label'), 'value' => $words->choice('summary.strips.count', count($strips->strips), [
                    'count' => count($strips->strips),
                    'fields' => $words->choice('summary.strips.fields', $fields, ['count' => $fields]),
                ])],
            ],
            'note' => $words->text('summary.note'),
        ];
    }

    /**
     * Since when a live article is on the site, and that it is featured.
     */
    private static function liveLine(bool $featured, ?CarbonImmutable $appeared, CardWords $words, string $locale): string
    {
        $line = $featured ? 'summary.line.live_featured' : 'summary.line.live';

        return $appeared === null ? $words->text($line.'_unknown') : $words->text($line, ['date' => Day::date($appeared, $locale)]);
    }

    /**
     * The card "In de lijst" (design 3.1): a sketch of the article in the list of the site beside the photo field and
     * the summary. The sketch keeps the title the server drew, which is typed in "De basis"; its date line says when
     * the article appeared, also one taken off the site, or will. While the article has no share image a shared link
     * shows the photo, so the field measures it as a link shows it and says what a link shows without one.
     *
     * @param  list<Screen>  $screens
     * @return array{
     *     url: string,
     *     photo: Photo,
     *     sketch: array{preview: string|null, title: list<array{text: string, emphasis: bool}>, date: string, summary: string, config: array<string, mixed>},
     *     summaryLimit: int,
     *     saved: bool,
     * }
     */
    private static function listing(Page $article, ArticleState $state, array $screens, ?int $photoId, ?MediaFile $file, ?MediaFolder $folder, bool $saved, ShareImageDescription $share, CardWords $words): array
    {
        $locale = Locale::launcher();
        $appeared = $article->dated_at ?? $article->published_at;
        $photo = PhotoField::make(
            name: 'photo',
            id: 'made-cms-foto',
            texts: ['news.new.photo', 'pages.show.share'],
            place: Emphasis::plain($article->title),
            value: $photoId,
            file: $file,
            refusal: $photoId === null ? null : ShareImageRefusal::of($file?->kind, $file?->mime),
            folder: $folder,
            screens: $screens,
            measures: $share->own === null,
            fallbackNotice: $share->fallback === null ? null : 'default',
        );
        $date = match (true) {
            $state === ArticleState::Live || $article->dated_at !== null => $appeared === null ? $words->text('summary.unknown') : Day::date($appeared, $locale),
            $state === ArticleState::Planned && $article->publish_at !== null => $words->text('listing.planned', ['date' => Day::date($article->publish_at, $locale)]),
            default => (string) __('made-cms-package::news.new.listing.sketch_date', [], $locale),
        };
        $summary = old('summary', $article->summary);

        return [
            'url' => NewsLinks::listing($article),
            'photo' => $photo,
            'sketch' => ArticleSketch::make(
                photo: $photo,
                file: $file,
                title: $article->title,
                date: $date,
                summary: is_string($summary) ? $summary : '',
                titleField: null,
            ),
            'summaryLimit' => ArticleSummary::maxLength(),
            'saved' => $saved,
        ];
    }

    /**
     * The choice of a category in "De basis" (design 3.1): the categories in their order and "Geen categorie" last, the
     * one chosen before a refusal, else that of the article; null without a category, so the card asks none.
     *
     * @return list<array{value: string, label: string, chosen: bool}>|null
     */
    private static function categories(Page $article, Categories $categories): ?array
    {
        if ($categories->isEmpty()) {
            return null;
        }

        $old = old(CategoryChoice::FIELD);

        return CategoryChoice::options($categories, is_string($old) ? $old : CategoryChoice::value($article->category_id), Locale::launcher());
    }

    /**
     * The choice of a writer in "De basis": "Kies een schrijver" first while the article has none, then the editors who
     * open the news, the writer of the article chosen and named as one who no longer does when that is so.
     *
     * @param  list<ScreenEditor>  $writers
     * @return list<array{value: string, label: string, chosen: bool}>
     */
    private static function writers(Page $article, array $writers, CardWords $words): array
    {
        $options = array_map(static fn (ScreenEditor $writer): array => [
            'value' => (string) $writer->id,
            'label' => $writer->opensScreen ? $writer->name : $words->text('author.no_access', ['name' => $writer->name]),
            'chosen' => $writer->id === $article->author_id,
        ], $writers);

        if (in_array(true, array_column($options, 'chosen'), true)) {
            return $options;
        }

        return [['value' => '', 'label' => $words->text('author.choose'), 'chosen' => true], ...$options];
    }

    /**
     * Whether the article has a photo, with or without an alt text by the rule of the library: a photo left without one
     * on purpose (decorative) has what it needs.
     */
    private static function photo(?MediaFile $file, CardWords $words): string
    {
        return match (true) {
            ! $file instanceof MediaFile => $words->text('summary.photo.none'),
            Str::squish((string) $file->alt) !== '' || $file->decorative => $words->text('summary.photo.with_alt'),
            default => $words->text('summary.photo.without_alt'),
        };
    }
}
