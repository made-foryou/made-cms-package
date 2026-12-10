<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageRemoval;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;

final class DescribePageRemoval
{
    use AsAction;

    /**
     * What removing a page asks, from the tree a screen has already (ListPages): the articles of a collection under its
     * overview page and the pages under it keep it from going;
     * a page that stood on the site (ArticleState::wasOnSite()) or that something points at (ListPageReferences) asks
     * where its visitors go. The proposal is the nearest published page above it, else the home page, else none; every
     * other published page with an address can be chosen. An article is found only in a tree with the articles
     * (ListPages(articles: true)): its overview page is then the page above it, and the other articles can be chosen.
     */
    public function handle(Page $page, PageTree $tree): PageRemoval
    {
        $node = $tree->find($page->id);
        $destinations = array_values(array_filter(
            $tree->flatten(),
            static fn (PageNode $each): bool => $each->id !== $page->id && $each->status === PageStatus::Published && $each->path !== null,
        ));

        $above = $this->publishedAbove($node, $tree);
        $home = $above === null ? $this->home($destinations) : null;

        return new PageRemoval(
            published: ArticleState::wasOnSite($page->status, $page->dated_at),
            children: $node === null ? 0 : count($node->children),
            articles: Page::query()->articles()->childrenOf($page)->count(),
            references: ListPageReferences::run($page),
            suggestion: $above ?? $home,
            suggestionAbove: $above !== null,
            choices: $destinations,
        );
    }

    private function publishedAbove(?PageNode $node, PageTree $tree): ?PageNode
    {
        $parent = $node?->parentId === null ? null : $tree->find($node->parentId);

        while ($parent !== null) {
            if ($parent->status === PageStatus::Published && $parent->path !== null) {
                return $parent;
            }

            $parent = $parent->parentId === null ? null : $tree->find($parent->parentId);
        }

        return null;
    }

    /**
     * @param  list<PageNode>  $destinations
     */
    private function home(array $destinations): ?PageNode
    {
        foreach ($destinations as $destination) {
            if ($destination->path?->value === PagePath::HOME) {
                return $destination;
            }
        }

        return null;
    }
}
