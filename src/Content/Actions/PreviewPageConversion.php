<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\PageConversion;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageToArticle;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\PageNotFound;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

final class PreviewPageConversion
{
    use AsAction;

    public function __construct(
        private readonly Collections $collections,
        private readonly Menus $menus,
    ) {}

    /**
     * What ConvertPageToArticle would do to a page, read only, for a list before anyone agrees: its address before and
     * after, the date it gets, the menus it leaves and the tags it loses, the strips the collection does not take and
     * why it cannot be converted, from the same rules (FindConversionRefusal, FindArticleAddress,
     * FindFirstPublication).
     *
     * @throws UnknownCollection
     * @throws OverviewPageMissing when no page lists the articles of the collection
     * @throws PageNotFound for a page that is deleted or not there
     */
    public function handle(PageToArticle $conversion): PageConversion
    {
        $collection = $this->collections->find($conversion->collection);
        $overview = FindOverviewPage::run($collection) ?? throw OverviewPageMissing::for($collection->key());
        $page = Page::query()->with('route')->find($conversion->pageId) ?? throw PageNotFound::id($conversion->pageId);

        $from = PagePath::fromString((string) $page->route?->path);
        $refusal = FindConversionRefusal::run($page, $collection, $overview);

        return new PageConversion(
            pageId: $page->id,
            title: $page->title,
            from: $from,
            to: $refusal === null ? FindArticleAddress::run($page, $overview) : $from,
            datedAt: FindFirstPublication::run($page),
            menus: $this->menusOf($page),
            tags: $this->tagsOf($page),
            disallowedStrips: self::disallowedStrips($page, $collection),
            refusal: $refusal,
        );
    }

    /**
     * @return list<string>
     */
    private function menusOf(Page $page): array
    {
        $others = [];

        foreach (MenuItem::query()->ofPage($page)->orderBy('menu')->pluck('menu') as $menu) {
            if ($this->menus->has($menu)) {
                $others[] = $menu;
            }
        }

        return $page->in_menu && $page->collection === null ? [Menus::MAIN, ...$others] : $others;
    }

    /**
     * @return list<string>
     */
    private function tagsOf(Page $page): array
    {
        return array_values(Tag::query()->whereKey(PageTag::query()->ofPage($page)->tagIds())->inNameOrder()->pluck('name')->map(strval(...))->all());
    }

    /**
     * @return list<string>
     */
    private static function disallowedStrips(Page $page, Collection $collection): array
    {
        $types = array_map(fn (array $strip): string => $strip['type'], [...$page->strips, ...$page->draft_strips ?? []]);

        return array_values(array_unique(array_filter($types, fn (string $type): bool => ! $collection->allows($type))));
    }
}
