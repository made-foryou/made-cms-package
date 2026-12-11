<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\ArticleState;

/**
 * What the list of the news screen looks for: a piece of the title, the address or the category, the statuses and the
 * categories of which an article must have one, and the switches that must all hold. Empty leaves every article in.
 */
final readonly class NewsSearch
{
    /**
     * The value of the articles without a category; the slug of a category never holds an underscore.
     */
    public const string NO_CATEGORY = 'no_category';

    /**
     * @param  string  $text  a piece of the title, the address or the name of the category; empty finds every article
     * @param  list<ArticleState>  $states  the word of the pill of an article
     * @param  bool  $attention  only the articles that ask attention
     * @param  bool  $changes  only the articles with changes in a draft
     * @param  bool  $featured  only the featured articles, also those not on the site yet
     * @param  list<string>  $categories  the slugs of categories, or self::NO_CATEGORY
     */
    public function __construct(
        public string $text = '',
        public array $states = [],
        public bool $attention = false,
        public bool $changes = false,
        public bool $featured = false,
        public array $categories = [],
    ) {}

    /**
     * Whether the list shows less than every article.
     */
    public function isFiltered(): bool
    {
        return $this->text !== '' || $this->states !== [] || $this->categories !== [] || $this->attention || $this->changes || $this->featured;
    }
}
