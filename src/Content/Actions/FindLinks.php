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
use Made\CmsPackage\Content\Enums\StripPresence;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Support\MediaLink;

final class FindLinks
{
    use AsAction;

    /**
     * The destinations of these link values, in the same few queries however many there are, and nothing asked
     * without a destination, a page or a file: every destination with the address a visitor opens (a page the current
     * path of its address while it is published, a strip that path with its anchor while the published page shows it
     * (LocateStrip), a file its lasting link, an address, a mailto: with its subject, a tel:), its default and the form
     * the side panel sends; and the address of every page, strip and file a link stored before it had a destination
     * goes to. The lasting link of a file says nothing of the media disk, so it needs none.
     *
     * @param  list<array<mixed>>  $values  the links as stored ({"link": id}, or a destination as a field takes it)
     */
    public function handle(array $values): LinkDestinations
    {
        $linkIds = [];
        $pageIds = [];
        $fileIds = [];
        $strips = [];

        foreach ($values as $value) {
            if (isset($value['link']) && is_numeric($value['link'])) {
                $linkIds[] = (int) $value['link'];

                continue;
            }

            $target = LinkTarget::from(Arr::except($value, ['new_tab', 'rel']));

            if ($target?->kind === LinkKind::Page) {
                $pageIds[] = (int) $target->pageId;
            } elseif ($target?->kind === LinkKind::Strip) {
                $strips[] = [(int) $target->pageId, (string) $target->stripId];
            } elseif ($target?->kind === LinkKind::File) {
                $fileIds[] = (int) $target->mediaId;
            }
        }

        $links = $linkIds === [] ? [] : Link::query()->whereKey(array_values(array_unique($linkIds)))->get()->all();
        $linkedStrips = array_map(static fn (Link $link): array => [(int) $link->page_id, (string) $link->strip_id], array_filter($links, static fn (Link $link): bool => $link->kind === LinkKind::Strip && $link->page_id !== null && $link->strip_id !== null));
        $pages = $this->pages([...$pageIds, ...array_column($strips, 0), ...array_map(static fn (Link $link): int => (int) $link->page_id, array_filter($links, static fn (Link $link): bool => $link->page_id !== null))]);
        $paths = array_map(static fn (Page $page): string => (string) $page->route?->path, $pages);
        $stripPaths = $this->stripPaths($pages, [...$strips, ...$linkedStrips]);
        $files = $this->files([...$fileIds, ...array_map(static fn (Link $link): int => (int) $link->media_id, array_filter($links, static fn (Link $link): bool => $link->media_id !== null))]);

        $hrefs = [];
        $defaults = [];
        $inputs = [];

        foreach ($links as $link) {
            $target = $this->targetOf($link);
            $hrefs[$link->id] = match ($link->kind) {
                LinkKind::Page => $paths[(int) $link->page_id] ?? null,
                LinkKind::Strip => $stripPaths[(int) $link->page_id][(string) $link->strip_id] ?? null,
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
            $this->only($stripPaths, $strips),
        );
    }

    /**
     * The pages a visitor can open, with their address, by their id.
     *
     * @param  list<int>  $ids
     * @return array<int, Page>
     */
    private function pages(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $pages = [];

        foreach (Page::query()->published()->whereKey(array_values(array_unique($ids)))->with('route')->get() as $page) {
            if ($page->route !== null) {
                $pages[$page->id] = $page;
            }
        }

        return $pages;
    }

    /**
     * The path with the anchor of every strip a visitor sees on these pages, by the id of the page and of the strip.
     *
     * @param  array<int, Page>  $pages
     * @param  list<array{int, string}>  $strips  the id of a page and of a strip on it
     * @return array<int, array<string, string>>
     */
    private function stripPaths(array $pages, array $strips): array
    {
        $paths = [];
        $anchors = [];

        foreach ($strips as [$pageId, $stripId]) {
            $page = $pages[$pageId] ?? null;

            if ($page === null || LocateStrip::run($page, $stripId) !== StripPresence::Shown) {
                continue;
            }

            $anchors[$pageId] ??= AnchorStrips::run($page);
            $paths[$pageId][$stripId] = $page->route?->path.'#'.$anchors[$pageId]->of($stripId);
        }

        return $paths;
    }

    /**
     * @param  array<int, array<string, string>>  $paths
     * @param  list<array{int, string}>  $strips
     * @return array<int, array<string, string>>
     */
    private function only(array $paths, array $strips): array
    {
        $only = [];

        foreach ($strips as [$pageId, $stripId]) {
            if (isset($paths[$pageId][$stripId])) {
                $only[$pageId][$stripId] = $paths[$pageId][$stripId];
            }
        }

        return $only;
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
     * The destination a stored row holds; null for a page (also of a strip) or a file that is gone for good.
     */
    private function targetOf(Link $link): ?LinkTarget
    {
        return match ($link->kind) {
            LinkKind::Page => $link->page_id === null ? null : LinkTarget::page($link->page_id),
            LinkKind::Strip => $link->page_id === null || $link->strip_id === null ? null : LinkTarget::strip($link->page_id, $link->strip_id),
            LinkKind::Address => LinkTarget::from(['url' => $link->url]),
            LinkKind::Email => LinkTarget::from(['email' => $link->email, 'subject' => $link->subject]),
            LinkKind::Phone => LinkTarget::from(['tel' => $link->phone]),
            LinkKind::File => $link->media_id === null ? null : LinkTarget::file($link->media_id),
        };
    }
}
