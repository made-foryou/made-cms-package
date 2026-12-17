<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Data\LinkedPlace;
use Made\CmsPackage\Content\Data\MediaPlace;
use Made\CmsPackage\Content\Enums\UsageVersion;

/**
 * What a screen says of the version a place of a file or a link is in: only in the draft, or no longer in the draft,
 * and still on the site only while the page is published (not an article taken off the site); nothing for a place in
 * both, or of a file of the page itself. The library, Alt-teksten and Links say it the same.
 */
final class PlaceNote
{
    public static function ofFile(MediaPlace $place, string $locale): ?string
    {
        return $place->ofPage()
            ? null
            : self::of($place->in(UsageVersion::Draft), $place->in(UsageVersion::Published), $place->pageHasDraft, $place->pagePublished, $locale);
    }

    public static function ofLink(LinkedPlace $place, string $locale): ?string
    {
        return self::of($place->inDraft, $place->inPublished, $place->pageHasDraft, $place->pagePublished, $locale);
    }

    private static function of(bool $inDraft, bool $inPublished, bool $pageHasDraft, bool $pagePublished, string $locale): ?string
    {
        return match (true) {
            ! $inPublished => (string) __('made-cms-package::media.library.draft_only', [], $locale),
            $inDraft || ! $pageHasDraft => null,
            $pagePublished => (string) __('made-cms-package::media.library.removed_in_draft', [], $locale),
            default => (string) __('made-cms-package::media.library.removed_from_draft', [], $locale),
        };
    }
}
