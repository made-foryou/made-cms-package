<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

final class FindFormerAddress
{
    use AsAction;

    /**
     * The newest address a page left that still sends its visitors to it (a redirect with origin moved from that page);
     * null when there is none. A redirect that came along to this page when another page was removed is no address it
     * left, and an address it left that sends its visitors elsewhere now is none either.
     */
    public function handle(Page $page): ?PagePath
    {
        $link = Link::query()->withKey(LinkTarget::page($page->id)->key())->first();

        if ($link === null) {
            return null;
        }

        $path = Redirect::query()->fromPage($page)->pointingAt($link)->ofOrigin(RedirectOrigin::Moved)->with('route')->orderByDesc('id')->first()?->route?->path;

        return $path === null ? null : PagePath::fromString($path);
    }
}
