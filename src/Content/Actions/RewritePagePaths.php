<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\ForwardedAddress;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\NewRedirect;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Models\Page;

final class RewritePagePaths
{
    use AsAction;

    /**
     * Gives a page a new address and the pages under it the addresses that follow from it, and leaves a permanent
     * redirect at the address every published page left, to that page: visitors and search engines that know it come
     * at the right place. So does an article taken off the site (ArticleState::takenOff()), whose redirect works again
     * once it is back. A page that was never published had no visitors, and a page without an address left none.
     *
     * It works out every address before it writes one, so an address that does not fit writes nothing. The caller
     * checks that no page has the new address and runs this in its transaction. The tree is consistent (every address
     * is that of its parent plus its slug), so no address in between clashes with another page, and no address a page
     * left is one a page gets. A redirect at any of the new addresses gives way: a page wins an address.
     *
     * @param  int|null  $editorId  the editor who moves the page, who made the redirects; null when that is not known
     * @return list<ForwardedAddress> the addresses that send their visitors on now, each parent before the pages under it
     *
     * @throws PagePathTooLong when the address of the page or of a page under it is longer than PagePath::MAX_LENGTH
     */
    public function handle(Page $page, PagePath $path, ?int $editorId = null): array
    {
        $page->load('route');
        $addresses = $this->addresses($page, $path);

        RemoveRedirectsAt::run(array_map(static fn (array $address): PagePath => $address[1], $addresses));

        $forwarded = [];

        foreach ($addresses as [$each, $address]) {
            $former = $each->route === null ? null : PagePath::fromString($each->route->path);

            $each->route()->updateOrCreate([], ['path' => $address->value]);
            $each->unsetRelation('route');

            if ($former !== null && $former != $address && self::wasOnSite($each)) {
                $forwarded[] = new ForwardedAddress($each->id, $former, $address);
            }
        }

        foreach ($forwarded as $address) {
            CreateRedirect::run(new NewRedirect($address->from, LinkTarget::page($address->pageId), origin: RedirectOrigin::Moved, editorId: $editorId, fromPageId: $address->pageId));
        }

        return $forwarded;
    }

    /**
     * The page and every page under it, each with its former address loaded and its new address, each parent before
     * the pages under it.
     *
     * @return list<array{Page, PagePath}>
     *
     * @throws PagePathTooLong
     */
    private function addresses(Page $page, PagePath $path): array
    {
        if (! $path->fits()) {
            throw PagePathTooLong::at($path);
        }

        $addresses = [[$page, $path]];

        foreach (Page::query()->childrenOf($page)->inMenuOrder()->with('route')->get() as $child) {
            array_push($addresses, ...$this->addresses($child, $path->child($child->slug)));
        }

        return $addresses;
    }

    private static function wasOnSite(Page $page): bool
    {
        return $page->status === PageStatus::Published || ArticleState::takenOff($page->status, $page->dated_at);
    }
}
