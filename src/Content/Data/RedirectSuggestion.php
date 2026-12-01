<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\RedirectSuggestionReason;

/**
 * A destination proposed for a dead door, with why: a published page, an address, or to ignore it (a bot path). It
 * holds facts; the screen makes the words.
 */
final readonly class RedirectSuggestion
{
    public function __construct(
        public RedirectSuggestionReason $reason,
        public ?PageNode $page = null,
        public ?string $url = null,
        public ?FormerAddress $former = null,
    ) {}

    public function ignores(): bool
    {
        return $this->reason === RedirectSuggestionReason::BotPath;
    }
}
