<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Suggestions;

use Made\CmsPackage\Content\Actions\CheckBotPath;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectSuggestion;
use Made\CmsPackage\Content\Data\RedirectSuggestionContext;
use Made\CmsPackage\Content\Enums\RedirectSuggestionReason;

/**
 * An address bots look for (CheckBotPath, "bots die WordPress zoeken"): it needs no destination, the proposal is to
 * ignore it.
 */
final readonly class BotPathRedirectTargetSource implements RedirectTargetSource
{
    public function suggest(PagePath $path, RedirectSuggestionContext $context): ?RedirectSuggestion
    {
        return CheckBotPath::run($path) ? new RedirectSuggestion(RedirectSuggestionReason::BotPath) : null;
    }
}
