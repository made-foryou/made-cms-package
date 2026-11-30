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
     * The newest address a page left that still sends its visitors to it (a redirect with origin moved); null when
     * there is none.
     */
    public function handle(Page $page): ?PagePath
    {
        $link = Link::query()->withKey(LinkTarget::page($page->id)->key())->first();

        if ($link === null) {
            return null;
        }

        $path = Redirect::query()->pointingAt($link)->ofOrigin(RedirectOrigin::Moved)->with('route')->orderByDesc('id')->first()?->route?->path;

        return $path === null ? null : PagePath::fromString($path);
    }
}
