<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Data\PageAttention;
use Made\CmsPackage\Content\Enums\AttentionReason;

/**
 * The words of a row of a page in a list (the pages screen, the news screen): what it asks for attention, its draft,
 * and when it changed last and by whom.
 */
final class PageNote
{
    /**
     * What a page asks for attention, each in a few words of its screen ($words: a page, an article), then the draft of
     * a published page since when it began. A draft that has waited too long is already one of the points, so it is not
     * said twice.
     *
     * @return list<string>
     */
    public static function of(PageAttention $attention, bool $published, bool $hasDraft, ?CarbonImmutable $draftSince, CardWords $words, string $locale): array
    {
        $notes = array_map(
            static fn (AttentionItem $item): string => $words->choice(
                'attention.reasons.'.$item->reason->value.'.short',
                (int) ($item->details['count'] ?? 1),
                $item->details,
            ),
            $attention->items,
        );
        $stale = array_filter($attention->items, static fn (AttentionItem $item): bool => $item->reason === AttentionReason::StaleDraft) !== [];

        if ($published && $hasDraft && ! $stale) {
            $notes[] = $draftSince === null
                ? self::text('notes.draft_changes', [], $locale)
                : self::text('notes.draft_since', ['day' => Day::of($draftSince, $locale)], $locale);
        }

        return $notes;
    }

    /**
     * A page that was never published: still empty, or not published yet.
     */
    public static function unpublished(bool $isEmpty, string $locale): string
    {
        return self::text($isEmpty ? 'notes.empty' : 'notes.unpublished', [], $locale);
    }

    /**
     * A day, with who it was when that is known: "20 okt · Menno".
     */
    public static function changed(CarbonImmutable $day, ?string $name, string $locale): string
    {
        $when = Day::of($day, $locale);

        return $name === null ? $when : self::text('index.modified_by', ['day' => $when, 'name' => $name], $locale);
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function text(string $key, array $replace, string $locale): string
    {
        return (string) __('made-cms-package::pages.'.$key, $replace, $locale);
    }
}
