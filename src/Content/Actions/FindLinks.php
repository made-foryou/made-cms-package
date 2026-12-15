<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Arr;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Support\MediaLink;

final class FindLinks
{
    use AsAction;

    /**
     * The destinations of these link values, in the same few queries however many there are, and nothing asked
     * without a destination, a page or a file: every destination with the address a visitor opens (a page the current path of
     * its address while it is published, a file its lasting link, an address, a mailto: with its subject, a tel:), its
     * default and the form the side panel sends; and the address of every page and file a link stored before it had a
     * destination goes to. The lasting link of a file says nothing of the media disk, so it needs none.
     *
     * @param  list<array<mixed>>  $values  the links as stored ({"link": id}, or a destination as a field takes it)
     */
    public function handle(array $values): LinkDestinations
    {
        $linkIds = [];
        $pageIds = [];
        $fileIds = [];

        foreach ($values as $value) {
            if (isset($value['link']) && is_numeric($value['link'])) {
                $linkIds[] = (int) $value['link'];

                continue;
            }

            $target = LinkTarget::from(Arr::except($value, ['new_tab', 'rel']));

            if ($target?->kind === LinkKind::Page) {
                $pageIds[] = (int) $target->pageId;
            } elseif ($target?->kind === LinkKind::File) {
                $fileIds[] = (int) $target->mediaId;
            }
        }

        $links = $linkIds === [] ? [] : Link::query()->whereKey(array_values(array_unique($linkIds)))->get()->all();
        $paths = $this->paths([...$pageIds, ...array_map(static fn (Link $link): int => (int) $link->page_id, array_filter($links, static fn (Link $link): bool => $link->page_id !== null))]);
        $files = $this->files([...$fileIds, ...array_map(static fn (Link $link): int => (int) $link->media_id, array_filter($links, static fn (Link $link): bool => $link->media_id !== null))]);

        $hrefs = [];
        $defaults = [];
        $inputs = [];

        foreach ($links as $link) {
            $target = $this->targetOf($link);
            $hrefs[$link->id] = match ($link->kind) {
                LinkKind::Page => $paths[(int) $link->page_id] ?? null,
                LinkKind::File => $files[(int) $link->media_id] ?? null,
                default => $target?->href(),
            };
            $defaults[$link->id] = LinkOptions::fromColumns($link->new_tab, $link->nofollow, $link->sponsored, $link->ugc);

            if ($target !== null) {
                $inputs[$link->id] = $target->fields();
            }
        }

        return new LinkDestinations(
            $hrefs,
            $defaults,
            $inputs,
            array_intersect_key($paths, array_flip($pageIds)),
            array_intersect_key($files, array_flip($fileIds)),
        );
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
     * The lasting links of the documents of the media library, by their id.
     *
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    private function files(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $urls = [];

        foreach (Media::query()->ofKind(MediaKind::Document)->whereKey(array_values(array_unique($ids)))->get(['id', 'ulid', 'name']) as $file) {
            $urls[$file->id] = MediaLink::url($file->ulid, $file->name);
        }

        return $urls;
    }

    /**
     * The destination a stored row holds; null for a page or a file that is gone for good.
     */
    private function targetOf(Link $link): ?LinkTarget
    {
        return match ($link->kind) {
            LinkKind::Page => $link->page_id === null ? null : LinkTarget::page($link->page_id),
            LinkKind::Address => LinkTarget::from(['url' => $link->url]),
            LinkKind::Email => LinkTarget::from(['email' => $link->email, 'subject' => $link->subject]),
            LinkKind::Phone => LinkTarget::from(['tel' => $link->phone]),
            LinkKind::File => $link->media_id === null ? null : LinkTarget::file($link->media_id),
        };
    }
}
