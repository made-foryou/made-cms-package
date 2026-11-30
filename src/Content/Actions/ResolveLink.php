<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Exceptions\InvalidPagePath;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;

final class ResolveLink
{
    use AsAction;

    /**
     * The destination of a link, stored once: found by its key, else made with the default of its kind. A path that is
     * the address of a page, also typed as a full address of the site, becomes a link to that page, so it follows the
     * page when it moves; a page in the bin is a destination too, which works again once the page is back. Null for a
     * page that is gone for good.
     *
     * Two saves at the same moment store it once: the insert leaves a row with the same key alone, so a transaction
     * around it never breaks off (PostgreSQL), and the read finds whichever row was first.
     */
    public function handle(LinkTarget $target): ?Link
    {
        $target = $this->pageAt($target) ?? $target;

        if ($target->kind === LinkKind::Page && ! Page::query()->withTrashed()->whereKey($target->pageId)->exists()) {
            return null;
        }

        $defaults = $target->defaults();
        $now = now();

        Link::query()->insertOrIgnore([
            'kind' => $target->kind->value,
            'target_key' => $target->key(),
            'page_id' => $target->pageId,
            'url' => $target->kind === LinkKind::Address ? $target->url : null,
            'email' => $target->email,
            'subject' => $target->subject,
            'phone' => $target->phone,
            'new_tab' => $defaults->newTab,
            'nofollow' => in_array(LinkRel::Nofollow, $defaults->rel, true),
            'sponsored' => in_array(LinkRel::Sponsored, $defaults->rel, true),
            'ugc' => in_array(LinkRel::Ugc, $defaults->rel, true),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return Link::query()->withKey($target->key())->firstOrFail();
    }

    /**
     * The page whose address is exactly this address on the site, typed as a path or in full, without a query or an
     * anchor. An address it cannot read as a path stays as typed.
     */
    private function pageAt(LinkTarget $target): ?LinkTarget
    {
        $address = $target->onSite();

        if ($address === null || preg_match('~^/[^?#]*$~', $address) !== 1) {
            return null;
        }

        try {
            $path = PagePath::fromString(rawurldecode($address));
        } catch (InvalidPagePath) {
            return null;
        }

        $page = Page::query()->atPath($path)->value('id');

        return is_numeric($page) ? LinkTarget::page((int) $page) : null;
    }
}
