<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\DeletedPages;
use Made\CmsPackage\Content\Data\FormerAddress;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Data\RedirectSuggestionContext;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Models\Redirect;

final class MakeRedirectSuggestionContext
{
    use AsAction;

    /**
     * What the sources of a proposed destination may know, from what was read already: it reads nothing itself. The
     * published pages with an address (also under a draft: a page counts by itself), the published articles apart,
     * and the former addresses: the redirects a page or an article left (moved, removed) or the former site brought,
     * and the pages in the bin.
     *
     * @param  PageTree  $tree  with the articles (ListPages::run(articles: true))
     * @param  iterable<Redirect>  $redirects  with their route, link and fromPage loaded
     */
    public function handle(PageTree $tree, DeletedPages $deleted, iterable $redirects): RedirectSuggestionContext
    {
        $pages = [];
        $articles = [];
        $byId = [];

        foreach ($tree->flatten() as $page) {
            if ($page->status !== PageStatus::Published || $page->path === null) {
                continue;
            }

            if ($page->collection === null) {
                $pages[$page->path->value] = $page;
            } else {
                $articles[$page->path->value] = $page;
            }

            $byId[$page->id] = $page;
        }

        $former = [];

        foreach ($redirects as $redirect) {
            if ($redirect->origin !== RedirectOrigin::Manual && $redirect->route !== null && $redirect->link !== null) {
                $former[] = $this->ofRedirect($redirect, $byId);
            }
        }

        foreach ($deleted->pages as $page) {
            $former[] = new FormerAddress($page->formerPath, $page->deletedAt, title: $page->title);
        }

        return new RedirectSuggestionContext($pages, $former, $articles);
    }

    /**
     * @param  array<int, PageNode>  $published
     */
    private function ofRedirect(Redirect $redirect, array $published): FormerAddress
    {
        $link = $redirect->link;

        return new FormerAddress(
            path: PagePath::fromString((string) $redirect->route?->path),
            until: CarbonImmutable::instance($redirect->created_at ?? now()),
            origin: $redirect->origin,
            title: $redirect->fromPage?->title,
            page: $link?->kind === LinkKind::Page ? ($published[(int) $link->page_id] ?? null) : null,
            url: $link?->kind === LinkKind::Address ? $link->url : null,
        );
    }
}
