<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Data\MediaPlace;
use Made\CmsPackage\Content\Enums\UsageVersion;

/**
 * What a screen says of the version a place of a file is in: only in the draft, or no longer in the draft, and still on
 * the site only while the page is published (not an article taken off the site); nothing for a place in both, or of the
 * page itself. The library and Alt-teksten say it the same.
 */
final class MediaPlaceNote
{
    public static function of(MediaPlace $place, string $locale): ?string
    {
        return match (true) {
            $place->ofPage() => null,
            ! $place->in(UsageVersion::Published) => (string) __('made-cms-package::media.library.draft_only', [], $locale),
            $place->in(UsageVersion::Draft) || ! $place->pageHasDraft => null,
            $place->pagePublished => (string) __('made-cms-package::media.library.removed_in_draft', [], $locale),
            default => (string) __('made-cms-package::media.library.removed_from_draft', [], $locale),
        };
    }
}
