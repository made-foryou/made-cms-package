<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What removing a page asks: whether it can go, what points at it, and where its visitors could go instead.
 */
final readonly class PageRemoval
{
    /**
     * @param  bool  $published  whether the page stood on the site (ArticleState::wasOnSite()): visitors and search engines
     *                           may know its address
     * @param  int  $children  the pages under it, which keep it from going
     * @param  int  $articles  the articles of a collection under it, its overview page, which keep it from going too
     * @param  PageNode|null  $suggestion  the published page proposed as the destination; null when there is none
     * @param  bool  $suggestionAbove  whether the proposed page lies above it; false for the home page it falls back to
     * @param  list<PageNode>  $choices  every published page with an address but this one, in the order of the tree
     */
    public function __construct(
        public bool $published,
        public int $children,
        public int $articles,
        public PageReferences $references,
        public ?PageNode $suggestion,
        public bool $suggestionAbove,
        public array $choices,
    ) {}

    public function blocked(): bool
    {
        return $this->children > 0 || $this->articles > 0;
    }

    /**
     * Whether removing it asks where its visitors go: it was published, or something points at it. A page that was
     * never published and that nothing points at goes with one confirmation.
     */
    public function asksDestination(): bool
    {
        return $this->published || ! $this->references->isEmpty();
    }
}
