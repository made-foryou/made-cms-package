<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Arr;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;

final class FindLinks
{
    use AsAction;

    /**
     * The destinations of these link values, in the same few queries however many there are, and nothing asked
     * without a destination or a page: every destination with the address a visitor opens (a page the current path of
     * its address while it is published, an address, a mailto: with its subject, a tel:), its default and the form the
     * side panel sends; and the path of every page a link stored before it had a destination goes to.
     *
     * @param  list<array<mixed>>  $values  the links as stored ({"link": id}, or a destination as a field takes it)
     */
    public function handle(array $values): LinkDestinations
    {
        $linkIds = [];
        $pageIds = [];

        foreach ($values as $value) {
            if (isset($value['link']) && is_numeric($value['link'])) {
                $linkIds[] = (int) $value['link'];

                continue;
            }

            $target = LinkTarget::from(Arr::except($value, ['new_tab', 'rel']));

            if ($target?->kind === LinkKind::Page) {
                $pageIds[] = (int) $target->pageId;
            }
        }

        $links = $linkIds === [] ? [] : Link::query()->whereKey(array_values(array_unique($linkIds)))->get()->all();
        $paths = $this->paths([...$pageIds, ...array_map(static fn (Link $link): int => (int) $link->page_id, array_filter($links, static fn (Link $link): bool => $link->page_id !== null))]);
        $hrefs = [];
        $defaults = [];
        $inputs = [];

        foreach ($links as $link) {
            $target = $this->targetOf($link);
            $hrefs[$link->id] = $link->kind === LinkKind::Page ? ($paths[(int) $link->page_id] ?? null) : $target?->href();
            $defaults[$link->id] = new LinkOptions($link->new_tab, array_values(array_filter(
                LinkRel::cases(),
                static fn (LinkRel $rel): bool => (bool) $link->getAttribute($rel->value),
            )));

            if ($target !== null) {
                $inputs[$link->id] = $target->input();
            }
        }

        return new LinkDestinations($hrefs, $defaults, $inputs, array_intersect_key($paths, array_flip($pageIds)));
    }

    /**
     * The paths of the pages a visitor can open, by their id.
     *
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    private function paths(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $paths = [];

        foreach (Page::query()->published()->whereKey(array_values(array_unique($ids)))->with('route')->get() as $page) {
            if ($page->route !== null) {
                $paths[$page->id] = $page->route->path;
            }
        }

        return $paths;
    }

    /**
     * The destination a stored row holds; null for a page that is gone for good.
     */
    private function targetOf(Link $link): ?LinkTarget
    {
        return match ($link->kind) {
            LinkKind::Page => $link->page_id === null ? null : LinkTarget::page($link->page_id),
            LinkKind::Address => LinkTarget::from(['url' => $link->url]),
            LinkKind::Email => LinkTarget::from(['email' => $link->email, 'subject' => $link->subject]),
            LinkKind::Phone => LinkTarget::from(['tel' => $link->phone]),
        };
    }
}
