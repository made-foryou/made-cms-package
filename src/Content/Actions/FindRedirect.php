<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectAnswer;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Models\Redirect;

final class FindRedirect
{
    use AsAction;

    /**
     * Where the redirect at an address sends its visitors now: a page of the site by its address, or an address as
     * typed. Null when no redirect works there: none at the address, one past its last day, or one whose destination a
     * visitor cannot open (a page that is a draft, in the bin or gone, as FindLinks says: a hidden page opens).
     */
    public function handle(PagePath $path): ?RedirectAnswer
    {
        $redirect = Redirect::query()->atPath($path)->active(now()->toImmutable())->with('link')->first();
        $link = $redirect?->link;

        if ($redirect === null || $link === null || ! in_array($link->kind, [LinkKind::Page, LinkKind::Address], true)) {
            return null;
        }

        $href = FindLinks::run([['link' => $link->id]])->href($link->id);

        if ($href === null) {
            return null;
        }

        return $link->kind === LinkKind::Page
            ? new RedirectAnswer($redirect->id, $redirect->type->status(), page: PagePath::fromString($href))
            : new RedirectAnswer($redirect->id, $redirect->type->status(), url: $href, onSite: LinkTarget::from(['url' => $href])?->onSite() !== null);
    }
}
