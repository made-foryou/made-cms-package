<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Actions\MeasureMeta;
use Made\CmsPackage\Content\Data\MetaLength;
use Made\CmsPackage\Content\Data\PageMeta;
use Made\CmsPackage\Content\Enums\MetaField;
use Made\CmsPackage\Content\Enums\PageKind;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Support\Locale;

/**
 * The card "Hoe Google hem ziet" on the screen of a page or of an article: what the page holds, the result in Google,
 * the counters as they start, and what cms.js needs to keep the counters and the result up to date while the editor
 * types.
 */
final class GoogleCard
{
    /**
     * @param  list<Screen>  $screens
     * @param  PageMeta  $meta  what the head of the page tells Google now (DescribePageMeta)
     * @param  string  $fallbackTitle  the title in Google while the page has none of its own (MakeFallbackTitle)
     * @param  string|null  $fallbackDescription  the description in Google while the page has none of its own
     *                                            (MakeFallbackDescription: the summary of an article), null for none
     * @param  bool  $saved  the card was saved right before
     * @param  CarbonImmutable|null  $googleSeen  the last day Googlebot fetched the page (FindGooglebotVisit)
     * @return array<string, mixed>
     */
    public static function make(Page $page, array $screens, PageMeta $meta, string $fallbackTitle, bool $saved, ?CarbonImmutable $googleSeen, CardWords $words, ?string $fallbackDescription = null): array
    {
        $followsDescription = $page->meta_description === null && $fallbackDescription !== null;

        return [
            'title' => $page->meta_title,
            'description' => $page->meta_description,
            'fallback' => $fallbackTitle,
            'descriptionFallback' => $fallbackDescription,
            'shownTitle' => $meta->title,
            'shownDescription' => $meta->description,
            'inSitemap' => $page->in_sitemap,
            'indexable' => $page->indexable,
            'hidden' => $page->hidden,
            'googleSeen' => $googleSeen === null ? null : $words->text('meta.in_sitemap.seen', ['when' => Day::ago($googleSeen, Locale::launcher())]),
            'address' => GoogleResult::address($meta->canonical),
            'titleCount' => self::counter(MeasureMeta::run(MetaField::Title, $meta->title), $page->meta_title === null ? 'count_fallback' : null),
            'descriptionCount' => self::counter(MeasureMeta::run(MetaField::Description, $meta->description), $followsDescription ? 'count_fallback_description' : null),
            'url' => PageLinks::meta($page),
            'overviewUrl' => in_array(Screen::MetaTags, $screens, true) ? self::overviewUrl($page) : null,
            'saved' => $saved,
            'config' => [
                'fallback' => $fallbackTitle,
                'descriptionFallback' => $fallbackDescription,
                'limits' => ['title' => MetaField::Title->limit(), 'description' => MetaField::Description->limit()],
                'texts' => [
                    'count' => $words->text('meta.count'),
                    'fallback' => $words->text('meta.count_fallback'),
                    'description_fallback' => $words->text('meta.count_fallback_description'),
                    'missing' => $words->text('meta.count_missing'),
                    'long' => $words->text('meta.count_long'),
                    'empty' => $words->text('meta.preview_empty'),
                    'sitemap' => $words->text('meta.in_sitemap.hint'),
                    'sitemap_noindex' => $words->text('meta.in_sitemap.noindex'),
                ],
            ],
        ];
    }

    /**
     * The Meta-overzicht beside the page: every page, or for an article the articles alone.
     */
    private static function overviewUrl(Page $page): string
    {
        return $page->collection === null ? Menu::url(Screen::MetaTags) : MetaLinks::screen(kind: PageKind::Article);
    }

    /**
     * The text under a field and its state, in the order cms.js follows: missing, too long, the text Google gets
     * without one of its own (the default title, the summary of an article).
     *
     * @param  'count_fallback'|'count_fallback_description'|null  $fallback  the text of a field that follows its fallback
     * @return array{key: string, replace: array{count: int, limit: int}, state: 'ontbreekt'|'te-lang'|null}
     */
    private static function counter(MetaLength $length, ?string $fallback): array
    {
        [$key, $state] = match (true) {
            $length->missing => ['count_missing', 'ontbreekt'],
            $length->tooLong => ['count_long', 'te-lang'],
            $fallback !== null => [$fallback, null],
            default => ['count', null],
        };

        return ['key' => $key, 'replace' => ['count' => $length->length, 'limit' => $length->limit], 'state' => $state];
    }
}
