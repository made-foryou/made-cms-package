<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Suggestions;

use Made\CmsPackage\Content\Actions\TakeOpeningSentences;
use Made\CmsPackage\Content\Data\DescriptionSuggestion;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Enums\MetaField;
use Made\CmsPackage\Content\Enums\SuggestionOrigin;
use Made\CmsPackage\Content\Models\Page;

/**
 * A description from the text of the page: the opening of the published strips, never the draft (TakeOpeningSentences),
 * in what Google shows of a description.
 */
final readonly class PageTextDescriptionSource implements DescriptionSource
{
    public function suggest(Page $page): ?DescriptionSuggestion
    {
        $opening = TakeOpeningSentences::run(PageStrips::fromArray($page->strips), MetaField::Description->limit());

        return $opening === null ? null : new DescriptionSuggestion($opening, SuggestionOrigin::PageText);
    }
}
