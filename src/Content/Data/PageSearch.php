<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\PageFacet;
use Made\CmsPackage\Content\Enums\PageFilter;
use Made\CmsPackage\Content\Enums\PageState;

/**
 * What a list of pages looks for: a piece of the name, the address or a tag, the filters that must all hold, and per
 * list the options of which a page must answer to one. Empty lists leave every page in.
 */
final readonly class PageSearch
{
    /**
     * The option of the list Menu for a page in no menu. A key of a menu never holds an underscore, so it never clashes.
     */
    public const string NO_MENU = 'no_menu';

    /**
     * The option of the list Type for an ordinary page. A key of a page type never holds an underscore either.
     */
    public const string NO_TYPE = 'no_type';

    /**
     * @param  string  $text  a piece of the name, the address or a tag; empty finds every page
     * @param  list<PageFilter>  $filters  every one must hold, such as PageFilter::Attention and PageFilter::Draft
     * @param  list<PageState>  $states  the word of the pill of a page
     * @param  list<string>  $menus  Menus::MAIN, a key of another menu of the site, or self::NO_MENU
     * @param  list<string>  $types  a key of a page type, or self::NO_TYPE
     * @param  list<int>  $tags  ids of tags
     */
    public function __construct(
        public string $text = '',
        public array $filters = [],
        public array $states = [],
        public array $menus = [],
        public array $types = [],
        public array $tags = [],
        public PageFilter $filter = PageFilter::All,
    ) {}

    /**
     * Whether the list shows less than every page.
     */
    public function isFiltered(): bool
    {
        return $this->text !== '' || $this->filter !== PageFilter::All || $this->filters !== []
            || array_any(PageFacet::cases(), fn (PageFacet $facet): bool => $this->chosen($facet) !== []);
    }

    /**
     * The options ticked in a list, as their values.
     *
     * @return list<string>
     */
    public function chosen(PageFacet $facet): array
    {
        return match ($facet) {
            PageFacet::Status => array_map(static fn (PageState $state): string => $state->value, $this->states),
            PageFacet::Menu => $this->menus,
            PageFacet::Type => $this->types,
            PageFacet::Tags => array_map(strval(...), $this->tags),
        };
    }
}
