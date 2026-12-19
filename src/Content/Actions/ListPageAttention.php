<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\AttentionContext;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Data\AttentionSources;
use Made\CmsPackage\Content\Data\PageAttention;
use Made\CmsPackage\Content\Models\Page;

final class ListPageAttention
{
    use AsAction;

    public function __construct(
        private readonly AttentionSources $sources,
    ) {}

    /**
     * What a page asks for attention, from every source (AttentionSources) and worked out when it is asked: the urgent
     * first, and within a severity in the order of the sources, so a source that joins later never shuffles the rest.
     * A list of pages hands the context it made from the pages it read; for one page the other pages Google shows are
     * read here, once, and the page itself takes the place of its own row: the sources read its measure in Google from
     * the context, and the row of forMeta() lacks the summary and the text the description of an article needs.
     */
    public function handle(Page $page, ?AttentionContext $context = null): PageAttention
    {
        $context ??= MakeAttentionContext::run(Page::query()->published()->visible()->indexable()->forMeta()->whereKeyNot($page->id)->get()->push($page));
        $items = [];

        foreach ($this->sources->sources as $source) {
            $items = [...$items, ...$source->items($page, $context)];
        }

        usort($items, static fn (AttentionItem $a, AttentionItem $b): int => $a->severity->rank() <=> $b->severity->rank());

        return new PageAttention($items);
    }
}
