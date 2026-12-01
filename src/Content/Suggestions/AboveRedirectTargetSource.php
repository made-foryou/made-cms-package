<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Suggestions;

use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectSuggestion;
use Made\CmsPackage\Content\Data\RedirectSuggestionContext;
use Made\CmsPackage\Content\Enums\RedirectSuggestionReason;

/**
 * The published page at an address above it, as removing a page proposes (DescribePageRemoval), else the home page.
 */
final readonly class AboveRedirectTargetSource implements RedirectTargetSource
{
    public function suggest(PagePath $path, RedirectSuggestionContext $context): ?RedirectSuggestion
    {
        $above = $context->publishedAbove($path);

        if ($above !== null) {
            return new RedirectSuggestion(RedirectSuggestionReason::Above, page: $above);
        }

        $home = $context->home();

        return $home === null ? null : new RedirectSuggestion(RedirectSuggestionReason::Home, page: $home);
    }
}
