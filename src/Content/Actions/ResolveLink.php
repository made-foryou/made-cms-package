<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

final class ResolveLink
{
    use AsAction;

    /**
     * The destination of a link, stored once: found by its key, else made with the default of its kind. A path that is
     * the address of a page, also typed as a full address of the site, becomes a link to that page, so it follows the
     * page when it moves; a page in the bin is a destination too, which works again once the page is back. A strip is a
     * destination while one version of its page holds it. Null for a page that is gone for good, a strip its page does
     * not hold, and a file that is no document of the media library.
     *
     * Two saves at the same moment store it once: the insert leaves a row with the same key alone, so a transaction
     * around it never breaks off (PostgreSQL), and the read finds whichever row was first.
     */
    public function handle(LinkTarget $target): ?Link
    {
        $target = MatchAddressToPage::run($target);

        if (! $this->exists($target)) {
            return null;
        }

        $defaults = $target->defaults();
        $now = now();

        Link::query()->insertOrIgnore([
            'kind' => $target->kind->value,
            'target_key' => $target->key(),
            'page_id' => $target->pageId,
            'strip_id' => $target->stripId,
            'media_id' => $target->mediaId,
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

    private function exists(LinkTarget $target): bool
    {
        return match ($target->kind) {
            LinkKind::Page => Page::query()->withTrashed()->whereKey($target->pageId)->exists(),
            LinkKind::Strip => $this->holdsStrip(Page::query()->withTrashed()->find($target->pageId), (string) $target->stripId),
            LinkKind::File => Media::query()->ofKind(MediaKind::Document)->whereKey($target->mediaId)->exists(),
            default => true,
        };
    }

    private function holdsStrip(?Page $page, string $stripId): bool
    {
        return $page !== null
            && (PageStrips::fromArray($page->strips)->find($stripId) !== null || PageStrips::fromArray($page->draft_strips ?? [])->find($stripId) !== null);
    }
}
