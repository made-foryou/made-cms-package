<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Suggestions;

use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectSuggestion;
use Made\CmsPackage\Content\Data\RedirectSuggestionContext;

/**
 * Where a proposed destination of a dead door comes from (SuggestRedirectTarget): the history of the address, the
 * addresses bots look for, a page with the same name, the page above; an AI later (#98).
 */
interface RedirectTargetSource
{
    public function suggest(PagePath $path, RedirectSuggestionContext $context): ?RedirectSuggestion;
}
