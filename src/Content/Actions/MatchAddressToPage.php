<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Exceptions\InvalidPagePath;
use Made\CmsPackage\Content\Models\Page;

final class MatchAddressToPage
{
    use AsAction;

    /**
     * The destination a link to this target becomes: the page whose address is exactly this address on the site, typed
     * as a path or in full, without a query or an anchor, so the link follows the page when it moves. Any other target,
     * and an address it cannot read as a path, stays as it is.
     */
    public function handle(LinkTarget $target): LinkTarget
    {
        $address = $target->onSite();

        if ($address === null || preg_match('~^/[^?#]*$~', $address) !== 1) {
            return $target;
        }

        try {
            $path = PagePath::fromString(rawurldecode($address));
        } catch (InvalidPagePath) {
            return $target;
        }

        $page = Page::query()->atPath($path)->value('id');

        return is_numeric($page) ? LinkTarget::page((int) $page) : $target;
    }
}
