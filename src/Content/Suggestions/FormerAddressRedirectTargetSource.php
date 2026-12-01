<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Suggestions;

use Made\CmsPackage\Content\Data\FormerAddress;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectSuggestion;
use Made\CmsPackage\Content\Data\RedirectSuggestionContext;
use Made\CmsPackage\Content\Enums\RedirectSuggestionReason;

/**
 * The history of an address (design 9.5: "Tot maart 2025 stond hier het aanmeldformulier"): an address at or above it
 * that a page left. Where that page went, the rest of the path follows when a page is there; a page in the bin gives
 * the published page above it. The nearest former address wins, then the newest; one whose destination no visitor
 * opens is passed by.
 */
final readonly class FormerAddressRedirectTargetSource implements RedirectTargetSource
{
    public function suggest(PagePath $path, RedirectSuggestionContext $context): ?RedirectSuggestion
    {
        foreach ($context->formerAddressesAt($path) as $former) {
            $suggestion = $this->from($former, $path, $context);

            if ($suggestion !== null) {
                return $suggestion;
            }
        }

        return null;
    }

    private function from(FormerAddress $former, PagePath $path, RedirectSuggestionContext $context): ?RedirectSuggestion
    {
        if ($former->origin === null) {
            $page = $context->publishedAbove($former->path) ?? $context->home();

            return $page === null ? null : new RedirectSuggestion(RedirectSuggestionReason::FormerAddress, page: $page, former: $former);
        }

        if ($former->page?->path !== null) {
            $rest = substr($path->value, strlen($former->path->value));
            $below = $rest === '' ? null : $context->page(PagePath::fromString($former->page->path->value.$rest));

            return new RedirectSuggestion(RedirectSuggestionReason::FormerAddress, page: $below ?? $former->page, former: $former);
        }

        return $former->url === null ? null : new RedirectSuggestion(RedirectSuggestionReason::FormerAddress, url: $former->url, former: $former);
    }
}
