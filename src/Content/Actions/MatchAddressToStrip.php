<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Exceptions\InvalidPagePath;
use Made\CmsPackage\Content\Models\Page;

final class MatchAddressToStrip
{
    use AsAction;

    /**
     * The destination a link in the content of a page to this target becomes: the strip whose anchor (AnchorStrips) an
     * address ends in, on the page of its path ("/lid-worden#aanmelden", typed as a path or in full) or, for a bare
     * anchor ("#aanmelden"), on the page the link is on. So a link typed before strips were destinations follows its
     * strip. Any other target stays as it is, also an anchor no strip of that page has and an address with a query. A
     * redirect keeps the address (ResolveLink): a page or an address is all it sends a visitor to.
     *
     * @param  Page|null  $linkedFrom  the page the link is on, with the strips it is about to store
     */
    public function handle(LinkTarget $target, ?Page $linkedFrom = null): LinkTarget
    {
        if ($target->kind !== LinkKind::Address || $target->url === null) {
            return $target;
        }

        [$page, $anchor] = str_starts_with($target->url, '#')
            ? [$linkedFrom?->exists === true ? $linkedFrom : null, substr($target->url, 1)]
            : $this->pageAndAnchorOf($target);

        if ($page !== null && $linkedFrom !== null && $page->is($linkedFrom)) {
            $page = $linkedFrom;
        }

        $strip = $page === null || $anchor === '' ? null : AnchorStrips::run($page)->stripAt(rawurldecode($anchor));

        return $page === null || $strip === null ? $target : LinkTarget::strip($page->id, $strip);
    }

    /**
     * The page at the path of an address on the site and the anchor after it; no page for an address elsewhere, with a
     * query or without an anchor.
     *
     * @return array{0: Page|null, 1: string}
     */
    private function pageAndAnchorOf(LinkTarget $target): array
    {
        $address = $target->onSite();

        if ($address === null || preg_match('~^(/[^?#]*)#(.+)$~', $address, $match) !== 1) {
            return [null, ''];
        }

        try {
            $path = PagePath::fromString(rawurldecode($match[1]));
        } catch (InvalidPagePath) {
            return [null, ''];
        }

        return [Page::query()->atPath($path)->first(), $match[2]];
    }
}
