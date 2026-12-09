<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Data\PageAttention;
use Made\CmsPackage\Content\Data\PageMedia;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Support\Locale;

/**
 * The card "Hoe hij ervoor staat" on the screen of a page or of an article, and its line in "In het kort": every point
 * in words, with the way to what solves it only where the editor may go. A page whose one point is that it is empty
 * says so in the line.
 */
final class AttentionCard
{
    /**
     * @param  list<Screen>  $screens
     * @param  PageMedia  $media  the files on the working copy (ListPageMedia), to name a photo without an alt text
     * @return array{
     *     items: list<array{severity: string, title: string, meta: string, action: string, url: string|null}>,
     *     summary: array{text: string, hint: string|null, flagged: bool},
     * }
     */
    public static function make(Page $page, array $screens, PageAttention $attention, PageMedia $media, CardWords $words): array
    {
        $locale = Locale::launcher();
        $point = static fn (AttentionItem $item, string $key): string => $words->choice(
            'attention.reasons.'.$item->reason->value.'.'.$key,
            (int) ($item->details['count'] ?? 1),
            self::facts($item, $media, $words, $locale),
        );
        $empty = $attention->count() === 1 && $attention->items[0]->reason === AttentionReason::Empty;

        return [
            'items' => array_map(static fn (AttentionItem $item): array => [
                'severity' => $item->severity->value,
                'title' => $point($item, 'title'),
                'meta' => $point($item, 'meta'),
                'action' => $point($item, match (true) {
                    $item->reason === AttentionReason::ImageWithoutAlt && MissingAltLinks::screen($screens) === Screen::AltTexts => 'action_alt_texts',
                    $item->reason === AttentionReason::ArticlePhotoWithoutAlt => match (MissingAltLinks::screen($screens)) {
                        Screen::AltTexts => 'action_alt_texts',
                        null => 'action_list',
                        default => 'action',
                    },
                    $item->reason === AttentionReason::BrokenLink && BrokenLinkLinks::screen($screens, $page) === PageScreen::of($page) => 'action_edit',
                    default => 'action',
                }),
                'url' => AttentionActions::url($item, $page, $screens),
            ], $attention->items),
            'summary' => [
                'text' => $empty ? $words->text('summary.empty') : $words->choice('summary.attention', $attention->count()),
                'hint' => match (true) {
                    $empty => $words->text('summary.empty_hint'),
                    $attention->isEmpty() => null,
                    default => $words->text('summary.attention_hint'),
                },
                'flagged' => ! $attention->isEmpty(),
            ],
        ];
    }

    /**
     * The facts the words of an attention point need: its details, the names it is about in a sentence (the strips of
     * more than one h1), for photos without an alt text the name of the one the page shows first and how many others
     * there are, and for broken links why the first is broken and in which strips they are.
     *
     * @return array<string, int|string>
     */
    private static function facts(AttentionItem $item, PageMedia $media, CardWords $words, string $locale): array
    {
        $facts = $item->names === [] ? $item->details : [...$item->details, 'names' => Words::few($item->names, $locale)];

        if ($item->reason === AttentionReason::BrokenLink) {
            return [
                ...$facts,
                'problem' => (string) __('made-cms-package::links.problems.'.($item->details['problem'] ?? 'broken'), ['target' => $item->details['target'] ?? ''], $locale),
                'place' => $words->choice('attention.reasons.broken_link.place', count($item->names), ['names' => Words::few($item->names, $locale)]),
                'others' => (int) ($item->details['count'] ?? 1) - 1,
            ];
        }

        if ($item->reason !== AttentionReason::ImageWithoutAlt) {
            return $facts;
        }

        $first = array_values(array_filter(
            $media->files,
            static fn (MediaFile $file): bool => $file->id === ($item->details['media'] ?? null),
        ))[0] ?? null;

        return [
            ...$facts,
            'name' => $first === null ? $words->text('attention.reasons.image_without_alt.unnamed') : MediaDetails::fileName($first),
            'others' => (int) ($item->details['count'] ?? 1) - 1,
        ];
    }
}
